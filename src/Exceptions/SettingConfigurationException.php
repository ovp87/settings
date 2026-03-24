<?php

declare(strict_types=1);

namespace Oulaa\Settings\Exceptions;

/**
 * Thrown for developer/programmer errors in setting configuration:
 * - min > max in a range setting
 * - type mismatch between stored and expected type in the repository
 * - other invariant violations that indicate incorrect code rather than user input
 *
 * This exception should NOT be caught in controllers to return a 422 response —
 * it signals a bug that needs to be fixed in code, not a user-facing validation failure.
 *
 * @see InvalidSettingState for user-facing validation errors that map to HTTP 422
 */
class SettingConfigurationException extends \RuntimeException
{

}
