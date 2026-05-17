<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Exception;

use MonkeysLegion\Process\Enum\Signal;

/**
 * Thrown when a process is terminated by a signal.
 */
class ProcessSignaledException extends ProcessException
{
    public function __construct(
        private readonly int $signalNumber,
    ) {
        $signal = Signal::tryFrom($this->signalNumber);
        $label = $signal !== null ? $signal->label() : "signal {$this->signalNumber}";

        parent::__construct("The process was terminated by {$label} ({$this->signalNumber}).");
    }

    public function getSignalNumber(): int
    {
        return $this->signalNumber;
    }

    public function getSignal(): ?Signal
    {
        return Signal::tryFrom($this->signalNumber);
    }
}
