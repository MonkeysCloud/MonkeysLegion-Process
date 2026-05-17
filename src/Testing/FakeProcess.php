<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Testing;

use MonkeysLegion\Process\Contracts\ProcessInterface;
use MonkeysLegion\Process\Contracts\ProcessResultInterface;
use MonkeysLegion\Process\Enum\ProcessStatus;
use MonkeysLegion\Process\Enum\Signal;
use MonkeysLegion\Process\ProcessResult;

/**
 * Fake process for unit testing without actual subprocess execution.
 */
final class FakeProcess implements ProcessInterface
{
    private string $output;
    private string $errorOutput;
    private int $exitCode;
    private ProcessStatus $status = ProcessStatus::Ready;

    /** @var list<string> */
    private array $command;

    /**
     * @param list<string> $command
     */
    private function __construct(
        array $command = [],
        string $output = '',
        string $errorOutput = '',
        int $exitCode = 0,
    ) {
        $this->command = $command;
        $this->output = $output;
        $this->errorOutput = $errorOutput;
        $this->exitCode = $exitCode;
    }

    /**
     * Create a configured fake.
     */
    public static function create(): PendingProcessFake
    {
        return new PendingProcessFake();
    }

    /**
     * Quick success fake.
     */
    public static function success(string $output = ''): self
    {
        return new self(output: $output, exitCode: 0);
    }

    /**
     * Quick failure fake.
     */
    public static function failure(string $errorOutput = '', int $exitCode = 1): self
    {
        return new self(errorOutput: $errorOutput, exitCode: $exitCode);
    }

    /**
     * Build from a PendingProcessFake.
     *
     * @param list<string> $command
     */
    public static function fromPending(
        PendingProcessFake $pending,
        array $command = [],
    ): self {
        return new self(
            command: $command,
            output: $pending->getOutput(),
            errorOutput: $pending->getErrorOutput(),
            exitCode: $pending->getExitCode(),
        );
    }

    /**
     * @param list<string> $command
     */
    public function setCommand(array $command): void
    {
        $this->command = $command;
    }

    // ── ProcessInterface ───────────────────────────────────────

    public function run(?callable $callback = null): ProcessResultInterface
    {
        $this->status = ProcessStatus::Running;

        if ($callback !== null) {
            if ($this->output !== '') {
                $callback('stdout', $this->output);
            }
            if ($this->errorOutput !== '') {
                $callback('stderr', $this->errorOutput);
            }
        }

        $this->status = ProcessStatus::Terminated;

        return new ProcessResult(
            $this->command,
            $this->exitCode,
            $this->output,
            $this->errorOutput,
        );
    }

    public function mustRun(?callable $callback = null): ProcessResultInterface
    {
        $result = $this->run($callback);
        $result->throwIfFailed();

        return $result;
    }

    public function start(?callable $callback = null): self
    {
        $this->status = ProcessStatus::Running;

        return $this;
    }

    public function wait(?callable $callback = null): ProcessResultInterface
    {
        $this->status = ProcessStatus::Terminated;

        return new ProcessResult(
            $this->command,
            $this->exitCode,
            $this->output,
            $this->errorOutput,
        );
    }

    /** @phpstan-ignore return.unusedType */
    public function stop(float $timeout = 10): ?int
    {
        $this->status = ProcessStatus::Terminated;

        return $this->exitCode;
    }

    public function signal(Signal|int $signal): self
    {
        return $this;
    }

    public function isRunning(): bool
    {
        return $this->status === ProcessStatus::Running;
    }

    public function isSuccessful(): bool
    {
        return $this->exitCode === 0;
    }

    public function getOutput(): string
    {
        return $this->output;
    }

    public function getErrorOutput(): string
    {
        return $this->errorOutput;
    }

    /** @phpstan-ignore return.unusedType */
    public function getExitCode(): ?int
    {
        return $this->exitCode;
    }

    /** @phpstan-ignore return.unusedType */
    public function getPid(): ?int
    {
        return 99999;
    }

    public function getStatus(): ProcessStatus
    {
        return $this->status;
    }

    /**
     * @return list<string>
     */
    public function getCommand(): array
    {
        return $this->command;
    }
}
