<?php

/**
 * Part of the Joomla Framework AI Package
 *
 * @copyright  (C) 2025 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\AI\Exception;

/**
 * Exception for authentication and authorization errors from AI providers.
 *
 * @since  __DEPLOY_VERSION__
 */
class AuthenticationException extends AIException
{
    /**
     * Constructor
     *
     * @param   string  $provider         The AI provider name
     * @param   array   $errorData        Raw error data from provider response
     * @param   int     $httpStatusCode   HTTP status code
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(string $provider, array $errorData, int $httpStatusCode)
    {
        $error = self::parseErrorData($errorData);
        $message = $error['message'] ?? ($error['code'] !== null ? 'Error: ' . $error['code'] : 'Authentication error');

        $detailedMessage = $this->buildDetailedMessage($provider, $error['type'] ?? 'Authentication', $message, $httpStatusCode, $error['code']);
        parent::__construct($detailedMessage, $provider, ['error_data' => $errorData], null, $httpStatusCode, $error['code']);
    }

    /**
     * Get comprehensive authentication error details in one formatted message.
     *
     * @return  string  Complete error information including provider, status, type, code, message, and retry info
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getAuthenticationErrorDetails(): string
    {
        return $this->getMessage();
    }
}
