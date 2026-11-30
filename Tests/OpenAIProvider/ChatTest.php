<?php

namespace Joomla\AI\Tests\OpenAIProvider;

use Joomla\AI\Exception\AIException;
use Joomla\AI\Exception\AuthenticationException;
use Joomla\AI\Exception\InvalidArgumentException;
use Joomla\AI\Exception\ProviderException;
use Joomla\AI\Exception\RateLimitException;
use Joomla\AI\Exception\UnserializableResponseException;
use Joomla\Http\Http;
use Joomla\Http\HttpFactory;
use Joomla\AI\Provider\OpenAIProvider;
use Joomla\AI\Tests\Stub\RoutingHttpTrait;
use Joomla\Http\Response as HttpResponse;
use PHPUnit\Framework\TestCase;

class ChatTest extends TestCase
{
    use RoutingHttpTrait;

    public function testSimpleChatCompletion()
    {
        // Test 1: Test chat method for successful completion

        $fakeChatResponseBody = json_encode([
            'id'      => 'chatcmpl-test',
            'object'  => 'chat.completion',
            'created' => time(),
            'model'   => 'gpt-4o-mini',
            'usage'   => ['prompt_tokens' => 5, 'completion_tokens' => 7, 'total_tokens' => 12],
            'choices' => [
                [
                    'index'         => 0,
                    'message'       => ['role' => 'assistant', 'content' => 'All good here!'],
                    'finish_reason' => 'stop',
                ],
            ],
        ]);

        $fakeModerationResponseBody = json_encode([
            'id'      => 'modr-test',
            'model'   => 'text-moderation-001',
            'results' => [
                [
                    'flagged'     => false,
                ],
            ],
        ]);

        $httpFactoryMock  = $this->createStub(HttpFactory::class);
        $httpClientMock   = $this->createStub(Http::class);

        $httpFactoryMock->method('getHttp')->willReturn($httpClientMock);

        $moderationResponse = new HttpResponse('php://memory', 200, ['Content-Type' => 'application/json']);
        $moderationResponse->getBody()->write($fakeModerationResponseBody);

        $chatResponse = new HttpResponse('php://memory', 200, ['Content-Type' => 'application/json']);
        $chatResponse->getBody()->write($fakeChatResponseBody);

        $httpClientMock->method('post')->willReturnOnConsecutiveCalls($moderationResponse, $chatResponse);

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'max_retries' => 0], $httpFactoryMock);
        $response = $provider->chat('Hello! How are you?', ['model' => 'gpt-4o-mini']);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame('All good here!', $response->getContent());
        $metadata = $response->getMetadata();
        $this->assertArrayHasKey('model', $metadata);
        $this->assertArrayHasKey('usage', $metadata);
    }

    public function testChatRaisesProviderException()
    {
        // Test 2: Test chat method raises ProviderException on server error

        $httpFactoryMock = $this->createStub(HttpFactory::class);
        $httpClientMock  = $this->createStub(Http::class);
        $httpFactoryMock->method('getHttp')->willReturn($httpClientMock);

        $moderationResponse = $this->createJsonResponse([
            'id' => 'modr-test',
            'model' => 'text-moderation-001',
            'results' => [['flagged' => false]],
        ]);

        $serverErrorResponse = $this->createJsonResponse([
            'error' => [
                'message' => 'Internal server error',
                'type'    => 'server_error',
            ],
        ], 500);

        $httpClientMock->method('post')->willReturnOnConsecutiveCalls($moderationResponse, $serverErrorResponse);

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'max_retries' => 0], $httpFactoryMock);

        $this->expectException(ProviderException::class);
        $this->expectExceptionMessage('Internal server error');
        $provider->chat('Hello!', ['model' => 'gpt-4o-mini']);
    }

    public function testChatRaisesAuthenticationException()
    {
        // Test 3: Test chat method raises AuthenticationException on unauthorized access

        $httpFactoryMock = $this->createStub(HttpFactory::class);
        $httpClientMock  = $this->createStub(Http::class);
        $httpFactoryMock->method('getHttp')->willReturn($httpClientMock);

        $moderationResponse = $this->createJsonResponse([
            'id' => 'modr-test',
            'model' => 'text-moderation-001',
            'results' => [['flagged' => false]],
        ]);

        $unauthorizedResponse = $this->createJsonResponse([
            'error' => [
                'message' => 'Incorrect API key provided',
                'type'    => 'invalid_request_error',
                'code'    => 'invalid_api_key',
            ],
        ], 401);

        $httpClientMock->method('post')->willReturnOnConsecutiveCalls($moderationResponse, $unauthorizedResponse);

        $provider = new OpenAIProvider(['api_key' => 'bad-key', 'max_retries' => 0], $httpFactoryMock);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Incorrect API key provided');
        $provider->chat('Hello!', ['model' => 'gpt-4o-mini']);
    }

    public function testChatRaisesRateLimitException()
    {
        // Test 4: Test chat method raises RateLimitException on too many requests

        $httpFactoryMock = $this->createStub(HttpFactory::class);
        $httpClientMock  = $this->createStub(Http::class);
        $httpFactoryMock->method('getHttp')->willReturn($httpClientMock);

        $moderationResponse = $this->createJsonResponse([
            'id' => 'modr-test',
            'model' => 'text-moderation-001',
            'results' => [['flagged' => false]],
        ]);

        $rateLimitResponse = $this->createJsonResponse([
            'error' => [
                'message' => 'Rate limit exceeded',
                'type'    => 'rate_limit_error',
            ],
        ], 429);

        $httpClientMock->method('post')->willReturnOnConsecutiveCalls($moderationResponse, $rateLimitResponse);

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'max_retries' => 0], $httpFactoryMock);

        $this->expectException(RateLimitException::class);
        $this->expectExceptionMessage('Rate limit exceeded');
        $provider->chat('Hello!', ['model' => 'gpt-4o-mini']);
    }

    public function testChatRaisesUnserializableResponse()
    {
        // Test 5: Test chat method raises UnserializableResponseException on invalid JSON

        $httpFactoryMock = $this->createStub(HttpFactory::class);
        $httpClientMock  = $this->createStub(Http::class);
        $httpFactoryMock->method('getHttp')->willReturn($httpClientMock);

        $moderationResponse = $this->createJsonResponse([
            'id' => 'modr-test',
            'model' => 'text-moderation-001',
            'results' => [['flagged' => false]],
        ]);

        $invalidJson = new HttpResponse('php://memory', 200, ['Content-Type' => 'application/json']);
        $invalidJson->getBody()->write('{ not valid json');

        $httpClientMock->method('post')->willReturnOnConsecutiveCalls($moderationResponse, $invalidJson);

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'max_retries' => 0], $httpFactoryMock);

        $this->expectException(UnserializableResponseException::class);
        $this->expectExceptionMessage('Syntax error');
        $provider->chat('Hello!', ['model' => 'gpt-4o-mini']);
    }

    public function testChatRaisesUnserializableResponseWhenChoicesMissing()
    {
        $httpFactoryMock = $this->createStub(HttpFactory::class);
        $httpClientMock  = $this->createStub(Http::class);
        $httpFactoryMock->method('getHttp')->willReturn($httpClientMock);

        $moderationResponse = $this->createJsonResponse([
            'id' => 'modr-test',
            'model' => 'text-moderation-001',
            'results' => [['flagged' => false]],
        ]);

        $malformed = $this->createJsonResponse(['id' => 'chatcmpl-broken', 'object' => 'chat.completion']);

        $httpClientMock->method('post')->willReturnOnConsecutiveCalls($moderationResponse, $malformed);

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'max_retries' => 0], $httpFactoryMock);

        $this->expectException(UnserializableResponseException::class);
        $this->expectExceptionMessage("Missing field 'choices.0'");
        $provider->chat('Hello!', ['model' => 'gpt-4o-mini']);
    }

    public function testChatHandlesBase64ContentInChoices()
    {
        // Test 6: Test chat method handles base64 encoded content in choices metadata

        $rawAudio = 'fake-audio-bytes';
        $encodedAudio = base64_encode($rawAudio);

        $moderationResponse = $this->createJsonResponse([
            'id' => 'modr-test',
            'model' => 'text-moderation-001',
            'results' => [['flagged' => false]],
        ]);

        $chatResponse = $this->createJsonResponse([
            'id' => 'chatcmpl-audio',
            'object' => 'chat.completion',
            'created' => time(),
            'model' => 'gpt-4o-mini',
            'usage' => [
                'prompt_tokens' => 9,
                'completion_tokens' => 12,
                'total_tokens' => 21,
            ],
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => $encodedAudio,
                        'mime_type' => 'audio/wav',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
        ]);

        $httpFactoryMock = $this->createStub(HttpFactory::class);
        $httpClientMock  = $this->createStub(Http::class);
        $httpFactoryMock->method('getHttp')->willReturn($httpClientMock);
        $httpClientMock->method('post')->willReturnOnConsecutiveCalls($moderationResponse, $chatResponse);

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'max_retries' => 0], $httpFactoryMock);

        $response = $provider->chat('Please return audio as base64.', ['model' => 'gpt-4o-mini']);

        $this->assertSame($encodedAudio, $response->getContent());

        $metadata = $response->getMetadata();
        $this->assertSame('gpt-4o-mini', $metadata['model']);
        $this->assertSame($encodedAudio, $metadata['choices'][0]['message']['content']);
        $this->assertSame('audio/wav', $metadata['choices'][0]['message']['mime_type']);

        $decoded = base64_decode($response->getContent(), true);
        $this->assertNotFalse($decoded);
        $this->assertSame($rawAudio, $decoded);
    }

    public function testVisionModeratesImageAndUsesChatOptions(): void
    {
        $provider = new OpenAIProvider(['api_key' => 'k', 'max_retries' => 0], $this->routingHttpFactory([
            'POST https://api.openai.com/v1/moderations' => ['results' => [['flagged' => false]]],
            'POST https://api.openai.com/v1/chat/completions' => [
                'model' => 'gpt-4o-mini',
                'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => 'A cat'], 'finish_reason' => 'stop']],
            ],
        ]));

        $response = $provider->vision('What is this?', 'https://example.com/cat.png', ['system' => 'Be brief.', 'detail' => 'low']);

        $this->assertSame('A cat', $response->getContent());
        $this->assertCount(2, $this->requests);
        $this->assertSame([
            ['type' => 'text', 'text' => 'What is this?'],
            ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/cat.png']],
        ], $this->sentJson(0)['input']);

        $sent = $this->sentJson(1);
        $this->assertSame('gpt-4o-mini', $sent['model']);
        $this->assertSame(['role' => 'system', 'content' => 'Be brief.'], $sent['messages'][0]);
        $this->assertSame(['url' => 'https://example.com/cat.png', 'detail' => 'low'], $sent['messages'][1]['content'][1]['image_url']);

        $this->expectException(InvalidArgumentException::class);
        $provider->vision('What is this?', 'https://example.com/cat.png', ['model' => 'gpt-3.5-turbo']);
    }

    public function testChatModeratesNewUserTurnsFromMessages(): void
    {
        $provider = new OpenAIProvider(['api_key' => 'k', 'max_retries' => 0], $this->routingHttpFactory([
            'POST https://api.openai.com/v1/moderations' => ['results' => [['flagged' => true]]],
            'POST https://api.openai.com/v1/chat/completions' => ['choices' => [['message' => ['role' => 'assistant', 'content' => 'ok'], 'finish_reason' => 'stop']]],
        ]));

        // A turn that only sends tool results has no new user input
        $provider->chat('', ['messages' => [
            ['role' => 'user', 'content' => 'Weather?'],
            ['role' => 'assistant', 'content' => null, 'tool_calls' => [['id' => 'c1', 'type' => 'function', 'function' => ['name' => 'weather', 'arguments' => '{}']]]],
            ['role' => 'tool', 'tool_call_id' => 'c1', 'content' => 'Sunny'],
        ]]);
        $this->assertSame('POST https://api.openai.com/v1/chat/completions', $this->requests[0]['method'] . ' ' . $this->requests[0]['url']);

        try {
            $provider->chat('Harmless', ['messages' => [
                ['role' => 'user', 'content' => 'Old turn'],
                ['role' => 'assistant', 'content' => 'Answer'],
                ['role' => 'user', 'content' => 'First new'],
                ['role' => 'user', 'content' => [
                    ['type' => 'text', 'text' => 'Second new'],
                    ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/a.png', 'detail' => 'low']],
                ]],
            ]]);
            $this->fail('Flagged input was sent');
        } catch (AIException $e) {
            $this->assertCount(2, $this->requests);
            $this->assertSame([
                ['type' => 'text', 'text' => 'First new'],
                ['type' => 'text', 'text' => 'Second new'],
                ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/a.png']],
            ], $this->sentJson(1)['input']);
        }
    }

    private function createJsonResponse(array $payload, int $status = 200): HttpResponse
    {
        $response = new HttpResponse('php://memory', $status, ['Content-Type' => 'application/json']);
        $stream   = $response->getBody();
        $stream->write(json_encode($payload));

        return $response;
    }
}
