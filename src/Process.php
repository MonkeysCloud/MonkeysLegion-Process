<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process;

use IteratorAggregate;
use Traversable;

use MonkeysLegion\Process\Contracts\ProcessInterface;
use MonkeysLegion\Process\Contracts\ProcessResultInterface;
use MonkeysLegion\Process\Enum\OutputType;
use MonkeysLegion\Process\Enum\ProcessStatus;
use MonkeysLegion\Process\Enum\Signal;
use MonkeysLegion\Process\Exception\ProcessException;
use MonkeysLegion\Process\Exception\ProcessFailedException;
use MonkeysLegion\Process\Exception\ProcessSignaledException;
use MonkeysLegion\Process\Exception\ProcessTimedOutException;

/**
 * Core subprocess execution engine backed by proc_open().
 *
 * Uses PHP 8.4 property hooks for live process state.
 *
 * @implements IteratorAggregate<int, array{OutputType, string}>
 */
final class Process implements ProcessInterface, IteratorAggregate
{
    /** @var list<string> */
    private readonly array $command;

    private ?string $cwd;

    /** @var array<string, string>|null */
    private ?array $env;

    private string|InputStream|null $input;

    private ?float $timeout;

    private ?float $idleTimeout = null;

    private bool $tty = false;

    private bool $pty = false;

    private bool $outputDisabled = false;

    /** @var resource|null */
    private mixed $process = null;

    /** @var array<int, resource> */
    private array $pipes = [];

    private string $stdout = '';

    private string $stderr = '';

    private int $incrementalOutputOffset = 0;

    private int $incrementalErrorOutputOffset = 0;

    private ?int $exitCode = null;

    private ?int $pid = null;

    private float $startTime = 0;

    private float $lastOutputTime = 0;

    private ProcessStatus $processStatus = ProcessStatus::Ready;

    /** @var callable(string, string): void|null */
    private mixed $callback = null;

    // ── Property Hooks ─────────────────────────────────────────

    /**
     * Whether the process is currently running.
     */
    public bool $isRunning {
        get => $this->processStatus === ProcessStatus::Running
            || $this->processStatus === ProcessStatus::Started;
    }

    /**
     * Whether the process exited with code 0.
     */
    public bool $isSuccessful {
        get => $this->exitCode === 0;
    }

    /**
     * The current status as a string.
     */
    public string $statusLabel {
        get => $this->processStatus->value;
    }

    // ── Constructor ────────────────────────────────────────────

    /**
     * @param list<string>               $command Command and arguments.
     * @param string|null                 $cwd     Working directory.
     * @param array<string, string>|null  $env     Environment variables.
     * @param string|InputStream|null     $input   Stdin data.
     * @param float|null                  $timeout Timeout in seconds (null = no timeout).
     */
    public function __construct(
        array $command,
        ?string $cwd = null,
        ?array $env = null,
        string|InputStream|null $input = null,
        ?float $timeout = 60,
    ) {
        $this->command = $command;
        $this->cwd = $cwd;
        $this->env = $env;
        $this->input = $input;
        $this->timeout = $timeout;
    }

    // ── Static Factories ───────────────────────────────────────

    /**
     * Create a Process from a raw shell command string.
     *
     * Use this when you need shell features (pipes, redirects, etc.).
     * WARNING: This uses shell parsing — validate inputs carefully.
     *
     * @param array<string, string>|null $env Environment variables.
     */
    public static function fromShellCommandline(
        string $command,
        ?string $cwd = null,
        ?array $env = null,
        ?float $timeout = 60,
    ): self {
        /** @var list<string> $parts */
        $parts = ['sh', '-c', $command];

        return new self(
            command: $parts,
            cwd: $cwd,
            env: $env,
            timeout: $timeout,
        );
    }

    // ── Configuration ──────────────────────────────────────────

    public function setTimeout(?float $timeout): self
    {
        $this->timeout = $timeout;

        return $this;
    }

    public function setIdleTimeout(?float $idleTimeout): self
    {
        $this->idleTimeout = $idleTimeout;

        return $this;
    }

    public function setWorkingDirectory(?string $cwd): self
    {
        $this->cwd = $cwd;

        return $this;
    }

    /**
     * @param array<string, string> $env
     */
    public function setEnv(array $env): self
    {
        $this->env = $env;

        return $this;
    }

    public function setInput(string|InputStream|null $input): self
    {
        $this->input = $input;

        return $this;
    }

    public function setTty(bool $tty): self
    {
        $this->tty = $tty;

        return $this;
    }

    public function setPty(bool $pty): self
    {
        $this->pty = $pty;

        return $this;
    }

    /**
     * Disable output capture to save memory on processes with large output.
     *
     * Must be called before start().
     */
    public function disableOutput(): self
    {
        if ($this->isRunning) {
            throw new ProcessException('Cannot disable output while the process is running.');
        }

        $this->outputDisabled = true;

        return $this;
    }

    /**
     * Re-enable output capture.
     */
    public function enableOutput(): self
    {
        if ($this->isRunning) {
            throw new ProcessException('Cannot enable output while the process is running.');
        }

        $this->outputDisabled = false;

        return $this;
    }

    /**
     * Whether output capture is disabled.
     */
    public function isOutputDisabled(): bool
    {
        return $this->outputDisabled;
    }

    // ── Config Getters ─────────────────────────────────────────

    public function getWorkingDirectory(): ?string
    {
        return $this->cwd;
    }

    /**
     * @return array<string, string>|null
     */
    public function getEnv(): ?array
    {
        return $this->env;
    }

    public function getTimeout(): ?float
    {
        return $this->timeout;
    }

    public function getIdleTimeout(): ?float
    {
        return $this->idleTimeout;
    }

    // ── Execution ──────────────────────────────────────────────

    public function run(?callable $callback = null): ProcessResultInterface
    {
        $this->start($callback);

        return $this->wait();
    }

    public function mustRun(?callable $callback = null): ProcessResultInterface
    {
        $result = $this->run($callback);

        if ($result->failed()) {
            throw new ProcessFailedException(
                $this->command,
                $result->exitCode(),
                $result->output(),
                $result->errorOutput(),
            );
        }

        return $result;
    }

    public function start(?callable $callback = null): self
    {
        if ($this->isRunning) {
            throw new ProcessException('Process is already running.');
        }

        $this->callback = $callback;
        $this->stdout = '';
        $this->stderr = '';
        $this->incrementalOutputOffset = 0;
        $this->incrementalErrorOutputOffset = 0;
        $this->exitCode = null;

        $descriptors = $this->buildDescriptors();
        $envVars = $this->env;

        $process = proc_open(
            $this->command,
            $descriptors,
            $this->pipes,
            $this->cwd,
            $envVars,
        );

        if (!is_resource($process)) {
            throw new ProcessException(
                'Unable to launch process: ' . implode(' ', $this->command),
            );
        }

        $this->process = $process;
        $this->processStatus = ProcessStatus::Started;
        $this->startTime = microtime(true);
        $this->lastOutputTime = $this->startTime;

        // Get PID
        $status = proc_get_status($process);
        $this->pid = $status['pid'];
        $this->processStatus = ProcessStatus::Running;

        // Write stdin
        if (isset($this->pipes[0])) {
            if ($this->input instanceof InputStream) {
                fwrite($this->pipes[0], $this->input->getContents());
            } elseif (is_string($this->input)) {
                fwrite($this->pipes[0], $this->input);
            }
            fclose($this->pipes[0]);
            unset($this->pipes[0]);
        }

        // Set non-blocking for async reads
        if (isset($this->pipes[1])) {
            stream_set_blocking($this->pipes[1], false);
        }
        if (isset($this->pipes[2])) {
            stream_set_blocking($this->pipes[2], false);
        }

        return $this;
    }

    public function wait(?callable $callback = null): ProcessResultInterface
    {
        if ($callback !== null) {
            $this->callback = $callback;
        }

        while ($this->isRunning) {
            $this->readPipes();
            $this->checkTimeout();

            usleep(1000); // 1ms poll
        }

        // Final read to drain any remaining output
        $this->readPipes();

        return new ProcessResult(
            $this->command,
            $this->exitCode ?? -1,
            $this->stdout,
            $this->stderr,
        );
    }

    public function stop(float $timeout = 10): ?int
    {
        if (!is_resource($this->process)) {
            return $this->exitCode;
        }

        // SIGTERM first
        $this->doSignal(Signal::SIGTERM->value);

        $start = microtime(true);
        while ($this->isRunning && (microtime(true) - $start) < $timeout) {
            usleep(10000); // 10ms
            $this->updateStatus();
        }

        // SIGKILL if still running
        if ($this->isRunning) {
            $this->doSignal(Signal::SIGKILL->value);
            usleep(10000);
            $this->updateStatus();
        }

        $this->closePipes();

        if (is_resource($this->process)) {
            proc_close($this->process);
            $this->process = null;
        }

        return $this->exitCode;
    }

    public function signal(Signal|int $signal): self
    {
        $sigNum = $signal instanceof Signal ? $signal->value : $signal;

        if (!$this->isRunning) {
            throw new ProcessException('Cannot send signal to a non-running process.');
        }

        $this->doSignal($sigNum);

        return $this;
    }

    /**
     * Stop the process and restart it.
     */
    public function restart(?callable $callback = null): self
    {
        if ($this->isRunning) {
            $this->stop();
        }

        return $this->start($callback);
    }

    // ── Output Access ──────────────────────────────────────────

    public function isRunning(): bool
    {
        $this->updateStatus();

        return $this->isRunning;
    }

    public function isSuccessful(): bool
    {
        return $this->isSuccessful;
    }

    public function getOutput(): string
    {
        if ($this->outputDisabled) {
            throw new ProcessException('Output is disabled. Call enableOutput() before capturing output.');
        }

        $this->readPipes();

        return $this->stdout;
    }

    public function getErrorOutput(): string
    {
        if ($this->outputDisabled) {
            throw new ProcessException('Output is disabled. Call enableOutput() before capturing output.');
        }

        $this->readPipes();

        return $this->stderr;
    }

    /**
     * Get only the new stdout since the last incremental call.
     */
    public function getIncrementalOutput(): string
    {
        if ($this->outputDisabled) {
            throw new ProcessException('Output is disabled.');
        }

        $this->readPipes();
        $data = substr($this->stdout, $this->incrementalOutputOffset);
        $this->incrementalOutputOffset = strlen($this->stdout);

        return $data;
    }

    /**
     * Get only the new stderr since the last incremental call.
     */
    public function getIncrementalErrorOutput(): string
    {
        if ($this->outputDisabled) {
            throw new ProcessException('Output is disabled.');
        }

        $this->readPipes();
        $data = substr($this->stderr, $this->incrementalErrorOutputOffset);
        $this->incrementalErrorOutputOffset = strlen($this->stderr);

        return $data;
    }

    /**
     * Clear the stdout buffer.
     */
    public function clearOutput(): self
    {
        $this->stdout = '';
        $this->incrementalOutputOffset = 0;

        return $this;
    }

    /**
     * Clear the stderr buffer.
     */
    public function clearErrorOutput(): self
    {
        $this->stderr = '';
        $this->incrementalErrorOutputOffset = 0;

        return $this;
    }

    public function getExitCode(): ?int
    {
        $this->updateStatus();

        return $this->exitCode;
    }

    public function getPid(): ?int
    {
        return $this->pid;
    }

    public function getStatus(): ProcessStatus
    {
        $this->updateStatus();

        return $this->processStatus;
    }

    /**
     * @return list<string>
     */
    public function getCommand(): array
    {
        return $this->command;
    }

    /**
     * Get the command as a display string.
     */
    public function getCommandLine(): string
    {
        return implode(' ', $this->command);
    }

    // ── IteratorAggregate ──────────────────────────────────────

    /**
     * Stream output in real-time via foreach.
     *
     * @return Traversable<int, array{OutputType, string}>
     */
    public function getIterator(): Traversable
    {
        $index = 0;

        while ($this->isRunning()) {
            $out = $this->getIncrementalOutput();
            if ($out !== '') {
                yield $index++ => [OutputType::Stdout, $out];
            }

            $err = $this->getIncrementalErrorOutput();
            if ($err !== '') {
                yield $index++ => [OutputType::Stderr, $err];
            }

            usleep(1000);
        }

        // Drain remaining
        $out = $this->getIncrementalOutput();
        if ($out !== '') {
            yield $index++ => [OutputType::Stdout, $out];
        }

        $err = $this->getIncrementalErrorOutput();
        if ($err !== '') {
            yield $index => [OutputType::Stderr, $err];
        }
    }

    // ── Internal ───────────────────────────────────────────────

    /**
     * @return array<int, array{string, string}|array{string}>
     */
    private function buildDescriptors(): array
    {
        if ($this->tty) {
            return [
                0 => ['file', '/dev/tty', 'r'],
                1 => ['file', '/dev/tty', 'w'],
                2 => ['file', '/dev/tty', 'w'],
            ];
        }

        if ($this->pty) {
            return [
                0 => ['pty'],
                1 => ['pty'],
                2 => ['pty'],
            ];
        }

        return [
            0 => ['pipe', 'r'], // stdin
            1 => ['pipe', 'w'], // stdout
            2 => ['pipe', 'w'], // stderr
        ];
    }

    private function readPipes(): void
    {
        if (isset($this->pipes[1])) {
            $data = stream_get_contents($this->pipes[1]);
            if (is_string($data) && $data !== '') {
                $this->stdout .= $data;
                $this->lastOutputTime = microtime(true);

                if ($this->callback !== null) {
                    ($this->callback)(OutputType::Stdout->value, $data);
                }
            }
        }

        if (isset($this->pipes[2])) {
            $data = stream_get_contents($this->pipes[2]);
            if (is_string($data) && $data !== '') {
                $this->stderr .= $data;
                $this->lastOutputTime = microtime(true);

                if ($this->callback !== null) {
                    ($this->callback)(OutputType::Stderr->value, $data);
                }
            }
        }
    }

    private function updateStatus(): void
    {
        if (!is_resource($this->process)) {
            return;
        }

        $status = proc_get_status($this->process);

        if (!$status['running']) {
            // Only update exit code from the first status read after termination
            if ($this->exitCode === null) {
                $this->exitCode = $status['exitcode'];

                // Check for signal termination
                if ($status['signaled'] && $status['termsig'] > 0) {
                    $this->exitCode = 128 + $status['termsig'];
                }
            }

            $this->processStatus = ProcessStatus::Terminated;
            $this->readPipes();
            $this->closePipes();

            if (is_resource($this->process)) {
                proc_close($this->process);
                $this->process = null;
            }
        }
    }

    private function checkTimeout(): void
    {
        $now = microtime(true);

        // General timeout
        if ($this->timeout !== null && ($now - $this->startTime) > $this->timeout) {
            $this->stop(0);
            throw new ProcessTimedOutException(
                ProcessTimedOutException::TYPE_GENERAL,
                $this->timeout,
            );
        }

        // Idle timeout
        if ($this->idleTimeout !== null && ($now - $this->lastOutputTime) > $this->idleTimeout) {
            $this->stop(0);
            throw new ProcessTimedOutException(
                ProcessTimedOutException::TYPE_IDLE,
                $this->idleTimeout,
            );
        }
    }

    private function doSignal(int $signal): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process, $signal);
        }
    }

    private function closePipes(): void
    {
        foreach ($this->pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        $this->pipes = [];
    }
}
