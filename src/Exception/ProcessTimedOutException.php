<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Exception;

/**
 * Thrown when a process exceeds its configured timeout.
 */
class ProcessTimedOutException extends ProcessException
{
    public const int TYPE_GENERAL = 1;
    public const int TYPE_IDLE = 2;

    public function __construct(
        private readonly int $timeoutType,
        private readonly float $timeout,
    ) {
        $typeLabel = $this->timeoutType === self::TYPE_IDLE ? 'idle timeout' : 'timeout';
        parent::__construct("The process exceeded the {$typeLabel} of {$this->timeout} seconds.");
    }

    public function getTimeoutType(): int
    {
        return $this->timeoutType;
    }

    public function getTimeout(): float
    {
        return $this->timeout;
    }

    public function isIdleTimeout(): bool
    {
        return $this->timeoutType === self::TYPE_IDLE;
    }
}
