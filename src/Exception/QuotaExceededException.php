<?php

/**
 * Part of the Joomla Framework AI Package
 *
 * @copyright  Copyright (C) 2025 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\AI\Exception;

/**
 * Exception thrown when the API provider indicates that billing limits, credit limits, or usage caps have been reached.
 *
 * @since __DEPLOY_VERSION__
 */
class QuotaExceededException extends AIException
{
    /**
     * Constructor.
     *
     * @param   string        $provider          The AI provider name
     * @param   int|null      $httpStatusCode    The actual HTTP status code from response
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(string $provider, array $errorData, ?int $httpStatusCode)
    {
        $error = self::parseErrorData($errorData);
        $message = $error['message'] ?? ($error['code'] !== null ? 'Error: ' . $error['code'] : 'Quota exceeded error');

        $detailedMessage = $this->buildDetailedMessage($provider, $error['type'] ?? 'Quota Exceeded', $message, $httpStatusCode, $error['code']);
        parent::__construct($detailedMessage, $provider, ['error_data' => $errorData], null, $httpStatusCode, $error['code']);
    }

    /**
     * Get comprehensive quota exceeded error details in one formatted message.
     *
     * @return  string  Complete error information including provider, status, type, code, message, and retry info
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getQuotaExceededErrorDetails(): string
    {
        return $this->getMessage();
    }
}
