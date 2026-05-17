<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process;

use MonkeysLegion\Process\Contracts\ProcessResultInterface;

/**
 * Convenience class for running inline PHP code as a subprocess.
 */
final class PhpProcess
{
    private readonly Process $process;

    /**
     * @param string                      $code    PHP code to execute (with or without <?php tag).
     * @param string|null                 $cwd     Working directory.
     * @param array<string, string>|null  $env     Environment variables.
     * @param float|null                  $timeout Timeout in seconds.
     */
    public function __construct(
        string $code,
        ?string $cwd = null,
        ?array $env = null,
        ?float $timeout = 60,
    ) {
        $phpBinary = ExecutableFinder::findPhp();

        $this->process = new Process(
            command: [$phpBinary, '-r', $this->stripPhpTag($code)],
            cwd: $cwd,
            env: $env,
            timeout: $timeout,
        );
    }

    /**
     * Run synchronously.
     */
    public function run(?callable $callback = null): ProcessResultInterface
    {
        return $this->process->run($callback);
    }

    /**
     * Run and throw on failure.
     */
    public function mustRun(?callable $callback = null): ProcessResultInterface
    {
        return $this->process->mustRun($callback);
    }

    /**
     * Start asynchronously.
     */
    public function start(?callable $callback = null): self
    {
        $this->process->start($callback);

        return $this;
    }

    /**
     * Wait for completion.
     */
    public function wait(?callable $callback = null): ProcessResultInterface
    {
        return $this->process->wait($callback);
    }

    /**
     * Get the underlying process.
     */
    public function getProcess(): Process
    {
        return $this->process;
    }

    /**
     * Strip <?php opening tag if present.
     */
    private function stripPhpTag(string $code): string
    {
        $code = trim($code);

        if (str_starts_with($code, '<?php')) {
            $code = substr($code, 5);
        }

        if (str_ends_with($code, '?>')) {
            $code = substr($code, 0, -2);
        }

        return trim($code);
    }
}
