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
 * Thrown when a process exits with a non-zero exit code.
 */
class ProcessFailedException extends ProcessException
{
    /**
     * @param list<string> $command
     */
    public function __construct(
        private readonly array $command,
        private readonly int $processExitCode,
        private readonly string $processOutput,
        private readonly string $processErrorOutput,
    ) {
        $cmd = implode(' ', $this->command);
        $message = "The command \"{$cmd}\" failed.\n\n"
            . "Exit Code: {$this->processExitCode}\n\n"
            . "Output:\n{$this->processOutput}\n\n"
            . "Error Output:\n{$this->processErrorOutput}";

        parent::__construct($message);
    }

    /**
     * @return list<string>
     */
    public function getCommand(): array
    {
        return $this->command;
    }

    public function getProcessExitCode(): int
    {
        return $this->processExitCode;
    }

    public function getProcessOutput(): string
    {
        return $this->processOutput;
    }

    public function getProcessErrorOutput(): string
    {
        return $this->processErrorOutput;
    }
}
