<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Testing;

/**
 * Builder for configuring FakeProcess instances.
 */
final class PendingProcessFake
{
    private string $output = '';
    private string $errorOutput = '';
    private int $exitCode = 0;

    /**
     * Set the fake stdout output.
     */
    public function withOutput(string $output): self
    {
        $this->output = $output;

        return $this;
    }

    /**
     * Set the fake stderr output.
     */
    public function withErrorOutput(string $errorOutput): self
    {
        $this->errorOutput = $errorOutput;

        return $this;
    }

    /**
     * Set the fake exit code.
     */
    public function withExitCode(int $exitCode): self
    {
        $this->exitCode = $exitCode;

        return $this;
    }

    /**
     * Build the FakeProcess.
     *
     * @param list<string> $command
     */
    public function build(array $command = []): FakeProcess
    {
        return FakeProcess::fromPending($this, $command);
    }

    public function getOutput(): string
    {
        return $this->output;
    }

    public function getErrorOutput(): string
    {
        return $this->errorOutput;
    }

    public function getExitCode(): int
    {
        return $this->exitCode;
    }
}
