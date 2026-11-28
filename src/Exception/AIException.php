<?php

/**
 * Part of the Joomla Framework AI Package
 *
 * @copyright  (C) 2025 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\AI\Exception;

/**
 * Base exception class for the AI framework.
 *
 * @since  __DEPLOY_VERSION__
 */
class AIException extends \Exception
{
    /**
     * The AI provider that caused the exception.
     *
     * @var string
     * @since  __DEPLOY_VERSION__
     */
    protected string $provider = '';

    /**
     * Additional context information about the error.
     *
     * @var array
     * @since  __DEPLOY_VERSION__
     */
    protected array $context = [];

    /**
     * HTTP status code if applicable.
     *
     * @var int|null
     * @since  __DEPLOY_VERSION__
     */
    protected ?int $httpStatusCode = null;

    /**
     * Provider-specific error code.
     *
     * @var string|null
     * @since  __DEPLOY_VERSION__
     */
    protected ?string $providerErrorCode = null;

    /**
     * Constructor.
     *
     * @param   string          $message            The exception message
     * @param   string          $provider           The AI provider name
     * @param   array           $context            Additional context information
     * @param   \Throwable|null $previous           Previous exception
     * @param   int|null        $httpStatusCode     HTTP status code if applicable
     * @param   string|null     $providerErrorCode  Provider-specific error code
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(string $message, string $provider, array $context, ?\Throwable $previous, ?int $httpStatusCode, ?string $providerErrorCode)
    {
        parent::__construct($message, 0, $previous);
        $this->provider = $provider;
        $this->context = $context;
        $this->httpStatusCode = $httpStatusCode;
        $this->providerErrorCode = $providerErrorCode;
    }

    /**
     * Get the provider name that caused this exception.
     *
     * @return  string  The provider name
     * @since  __DEPLOY_VERSION__
     */
    public function getProvider(): string
    {
        return $this->provider;
    }

    /**
     * Get additional context information about the error.
     *
     * @return  array  Context information
     * @since  __DEPLOY_VERSION__
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Get the HTTP status code if applicable.
     *
     * @return  int|null  HTTP status code or null
     * @since  __DEPLOY_VERSION__
     */
    public function getHttpStatusCode(): ?int
    {
        return $this->httpStatusCode;
    }

    /**
     * Get the provider-specific error code.
     *
     * @return  string|null  Provider error code or null
     * @since  __DEPLOY_VERSION__
     */
    public function getProviderErrorCode(): ?string
    {
        return $this->providerErrorCode;
    }

    /**
     * Check if this exception is retryable.
     *
     * @return  bool  True if retryable, false otherwise
     * @since  __DEPLOY_VERSION__
     */
    public function isRetryable(): bool
    {
        return false;
    }

    /**
     * Read message, type and code from a provider error body. Handles the OpenAI and Anthropic shape
     * {"error": {"message", "type", "code"}}, a plain {"error": "..."} (Ollama, xAI) and top-level fields.
     *
     * @param   array  $errorData  The decoded error body
     *
     * @return  array{message: ?string, type: ?string, code: ?string}  Missing or unusable values are null
     * @since   __DEPLOY_VERSION__
     */
    public static function parseErrorData(array $errorData): array
    {
        $nested = is_array($errorData['error'] ?? null) ? $errorData['error'] : [];
        $text = static fn (mixed $value): ?string => is_scalar($value) && (string) $value !== '' ? (string) $value : null;
        $message = static fn (mixed $value): ?string => $text(is_array($value) ? implode('. ', array_filter($value, 'is_scalar')) : $value);

        return [
            'message' => $message($nested['message'] ?? null) ?? (is_string($errorData['error'] ?? null) ? $text($errorData['error']) : null) ?? $message($errorData['message'] ?? null),
            'type'    => $text($nested['type'] ?? null) ?? $text($errorData['type'] ?? null),
            'code'    => $text($nested['code'] ?? null) ?? $text($errorData['code'] ?? null),
        ];
    }

    /**
     * Build a detailed error message for all AI exceptions.
     *
     * @param   string        $provider           The AI provider name
     * @param   string        $errorType          The error type (e.g. Authentication, Rate Limit, etc.)
     * @param   string        $message            The error message
     * @param   int|null      $httpStatusCode     HTTP status code
     * @param   string|int|null $providerErrorCode Provider-specific error code
     *
     * @return  string  Detailed error message
     */
    protected function buildDetailedMessage(string $provider, string $errorType, string $message, ?int $httpStatusCode = null, string|int|null $providerErrorCode = null): string
    {
        $details = [];
        $details[] = "Provider: {$provider}";
        $details[] = "HTTP Status: " . ($httpStatusCode ?? 'Unknown');
        $details[] = "Error Type: {$errorType}";
        if ($providerErrorCode) {
            $details[] = "Error Code: {$providerErrorCode}";
        }
        $details[] = "Message: {$message}";
        return implode("\n", $details);
    }
}
