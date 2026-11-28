<?php

namespace Joomla\AI\Tests;

use Joomla\AI\Exception\AIException;
use Joomla\AI\Exception\ProviderException;
use Joomla\AI\Exception\QuotaExceededException;
use Joomla\AI\Provider\AnthropicProvider;
use Joomla\AI\Tests\Stub\RoutingHttpTrait;
use PHPUnit\Framework\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RoutingHttpTrait;

    private const MESSAGES = 'POST https://api.anthropic.com/v1/messages';

    public function testParseErrorDataHandlesProviderShapes(): void
    {
        $this->assertSame(
            ['message' => 'Overloaded', 'type' => 'overloaded_error', 'code' => null],
            AIException::parseErrorData(['type' => 'error', 'error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']])
        );
        $this->assertSame(
            ['message' => 'model "x" not found', 'type' => null, 'code' => null],
            AIException::parseErrorData(['error' => 'model "x" not found'])
        );
        $this->assertSame(
            ['message' => 'Bad key', 'type' => 'invalid_request_error', 'code' => '401'],
            AIException::parseErrorData(['error' => ['message' => 'Bad key', 'type' => 'invalid_request_error', 'code' => 401]])
        );
        $this->assertSame(
            ['message' => 'a. b', 'type' => null, 'code' => null],
            AIException::parseErrorData(['message' => ['a', 'b'], 'error' => ['message' => null, 'code' => ['nested']]])
        );
    }

    public function testProviderExceptionAcceptsErrorWithoutMessage(): void
    {
        $e = new ProviderException('Test', ['error' => ['type' => 'server_error']], 500, 42);

        $this->assertSame('42', $e->getProviderErrorCode());
        $this->assertStringContainsString('Error Type: server_error', $e->getMessage());
        $this->assertStringContainsString('Unknown provider error', $e->getMessage());
    }

    public function testErrorResponsesUseNestedTypeAndPlainErrorMessages(): void
    {
        $provider = $this->provider([self::MESSAGES => ['sequence' => [
            $this->jsonResponse(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'max_tokens too large']], 400),
            $this->jsonResponse(['error' => 'model not found'], 404),
            $this->jsonResponse(['error' => 'Monthly quota exceeded'], 429),
        ]]]);

        try {
            $provider->chat('Hi');
            $this->fail('Expected ProviderException');
        } catch (ProviderException $e) {
            $this->assertSame('invalid_request_error', $e->getProviderErrorCode());
            $this->assertStringContainsString('max_tokens too large', $e->getMessage());
        }

        try {
            $provider->chat('Hi');
            $this->fail('Expected ProviderException');
        } catch (ProviderException $e) {
            $this->assertStringContainsString('Message: model not found', $e->getMessage());
        }

        $this->expectException(QuotaExceededException::class);
        $provider->chat('Hi');
    }

    public function testInvalidUtf8IsRejectedBeforeSending(): void
    {
        $provider = $this->provider([]);

        try {
            $provider->chat("Invalid \xB1\x31");
            $this->fail('Expected ProviderException');
        } catch (ProviderException $e) {
            $this->assertInstanceOf(\JsonException::class, $e->getPrevious());
            $this->assertStringContainsString('Failed to encode JSON', $e->getMessage());
        }

        $this->assertSame([], $this->requests);
    }

    private function provider(array $routes): AnthropicProvider
    {
        return new AnthropicProvider(['api_key' => 'k', 'max_retries' => 0], $this->routingHttpFactory($routes));
    }
}
