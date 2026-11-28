<?php

/**
 * Part of the Joomla Framework AI Package
 *
 * @copyright  Copyright (C) 2025 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\AI\Exception;

/**
 * Exception thrown when the API provider indicates that too many requests have been sent in a given time period.
 *
 * @since __DEPLOY_VERSION__
 */
class RateLimitException extends AIException
{
    /**
     * Constructor.
     *
     * @param   string        $provider          The AI provider name
     * @param   array         $errorData         Additional error data
     * @param   int|null      $httpStatusCode    The actual HTTP status code from response
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(string $provider, array $errorData, ?int $httpStatusCode)
    {
        $error = self::parseErrorData($errorData);
        $message = $error['message'] ?? ($error['code'] !== null ? 'Error: ' . $error['code'] : 'Rate limit exceeded error');

        $detailedMessage = $this->buildDetailedMessage($provider, $error['type'] ?? 'Rate Limit Exceeded', $message, $httpStatusCode, $error['code']);
        parent::__construct($detailedMessage, $provider, ['error_data' => $errorData], null, $httpStatusCode, $error['code']);
    }

    /**
     * Get comprehensive rate limit error details in one formatted message.
     *
     * @return  string  Complete error information including provider, status, type, code, message, and retry info
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getRateLimitErrorDetails(): string
    {
        return $this->getMessage();
    }
}
