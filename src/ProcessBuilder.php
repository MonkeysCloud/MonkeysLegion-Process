<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process;

/**
 * Fluent builder for constructing Process instances.
 */
final class ProcessBuilder
{
    /** @var list<string> */
    private array $command;

    private ?string $cwd = null;

    /** @var array<string, string> */
    private array $env = [];

    private string|InputStream|null $input = null;

    private ?float $timeout = 60;

    private ?float $idleTimeout = null;

    private bool $tty = false;

    private bool $pty = false;

    /**
     * @param list<string> $command
     */
    private function __construct(array $command)
    {
        $this->command = $command;
    }

    /**
     * Create a builder with the command parts.
     */
    public static function create(string ...$command): self
    {
        return new self(array_values($command));
    }

    /**
     * Create from a CommandLine builder.
     */
    public static function fromCommandLine(CommandLine $commandLine): self
    {
        return new self($commandLine->toArray());
    }

    /**
     * Create from a raw shell command string (pipes, redirects, etc.).
     */
    public static function shell(string $command): self
    {
        return new self(['sh', '-c', $command]);
    }

    /**
     * Set the working directory.
     */
    public function withCwd(string $cwd): self
    {
        $this->cwd = $cwd;

        return $this;
    }

    /**
     * Set environment variables (replaces any existing).
     *
     * @param array<string, string> $env
     */
    public function withEnv(array $env): self
    {
        $this->env = $env;

        return $this;
    }

    /**
     * Add a single environment variable.
     */
    public function addEnv(string $key, string $value): self
    {
        $this->env[$key] = $value;

        return $this;
    }

    /**
     * Set stdin data.
     */
    public function withInput(string|InputStream $input): self
    {
        $this->input = $input;

        return $this;
    }

    /**
     * Set the process timeout in seconds.
     */
    public function withTimeout(?float $timeout): self
    {
        $this->timeout = $timeout;

        return $this;
    }

    /**
     * Set the idle timeout in seconds.
     */
    public function withIdleTimeout(?float $idleTimeout): self
    {
        $this->idleTimeout = $idleTimeout;

        return $this;
    }

    /**
     * Enable TTY mode.
     */
    public function withTty(bool $tty = true): self
    {
        $this->tty = $tty;

        return $this;
    }

    /**
     * Enable PTY mode.
     */
    public function withPty(bool $pty = true): self
    {
        $this->pty = $pty;

        return $this;
    }

    /**
     * Build the Process instance.
     */
    public function build(): Process
    {
        $env = $this->env !== [] ? $this->env : null;

        $process = new Process(
            command: $this->command,
            cwd: $this->cwd,
            env: $env,
            input: $this->input,
            timeout: $this->timeout,
        );

        if ($this->idleTimeout !== null) {
            $process->setIdleTimeout($this->idleTimeout);
        }

        if ($this->tty) {
            $process->setTty(true);
        }

        if ($this->pty) {
            $process->setPty(true);
        }

        return $process;
    }

    /**
     * Build and run the process synchronously.
     */
    public function run(?callable $callback = null): ProcessResult
    {
        $result = $this->build()->run($callback);
        \assert($result instanceof ProcessResult);

        return $result;
    }

    /**
     * Build, run, and throw on failure.
     */
    public function mustRun(?callable $callback = null): ProcessResult
    {
        $result = $this->build()->mustRun($callback);
        \assert($result instanceof ProcessResult);

        return $result;
    }
}
