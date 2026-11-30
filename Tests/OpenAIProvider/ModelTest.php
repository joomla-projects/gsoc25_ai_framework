<?php

namespace Joomla\AI\Tests\OpenAIProvider;

use Joomla\AI\Provider\OpenAIProvider;
use Joomla\AI\Tests\Stub\RoutingHttpTrait;
use Joomla\Http\Response as HttpResponse;
use PHPUnit\Framework\TestCase;

class ModelTest extends TestCase
{
    use RoutingHttpTrait;

    private const MODERATION = 'POST https://api.openai.com/v1/moderations';

    private const CHAT = 'POST https://api.openai.com/v1/chat/completions';

    public function testChatModelPrecedence()
    {
        $completion = ['choices' => [['message' => ['role' => 'assistant', 'content' => 'ok'], 'finish_reason' => 'stop']]];

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'model' => 'gpt-3.5-turbo', 'moderate_input' => false], $this->routingHttpFactory([
            self::CHAT => ['sequence' => [$completion, $completion]],
        ]));

        $provider->chat('one');
        $provider->chat('two', ['model' => 'gpt-4o-mini']);

        $this->assertSame('gpt-3.5-turbo', $this->sentJson(0)['model']);
        $this->assertSame('gpt-4o-mini', $this->sentJson(1)['model']);
    }

    public function testGenerateImageIgnoresChatModelOption()
    {
        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'model' => 'gpt-4o'], $this->routingHttpFactory([
            self::MODERATION => ['results' => [['flagged' => false]]],
            'POST https://api.openai.com/v1/images/generations' => ['data' => [['b64_json' => base64_encode('image-data')]]],
        ]));

        $response = $provider->generateImage('A playful kitten in space');

        $this->assertSame('dall-e-2', $this->sentJson(1)['model']);
        $this->assertSame(base64_encode('image-data'), $response->getContent());
    }

    public function testSpeechUsesSpeechModelOption()
    {
        $factory = $this->routingHttpFactory([
            self::MODERATION => ['results' => [['flagged' => false]]],
            'POST https://api.openai.com/v1/audio/speech' => new HttpResponse('php://memory', 200, ['Content-Type' => 'audio/mpeg']),
        ]);

        $provider = new OpenAIProvider(['api_key' => 'test-api-key', 'model' => 'gpt-4o', 'speech_model' => 'tts-1'], $factory);
        $provider->speech('Hello');

        $this->assertSame('tts-1', $this->sentJson(1)['model']);
    }
}
