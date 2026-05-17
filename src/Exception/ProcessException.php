<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Exception;

use RuntimeException;

/**
 * Base exception for all process-related errors.
 */
class ProcessException extends RuntimeException
{
    public static function wrap(string $message, ?\Throwable $previous = null): self
    {
        return new self($message, 0, $previous);
    }
}
