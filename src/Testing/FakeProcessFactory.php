<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Testing;

use MonkeysLegion\Process\Contracts\ProcessFactoryInterface;
use MonkeysLegion\Process\Contracts\ProcessInterface;
use MonkeysLegion\Process\Exception\ProcessException;

/**
 * Factory that returns FakeProcess instances based on command pattern matching.
 *
 * Useful for integration tests to avoid real subprocess execution.
 */
final class FakeProcessFactory implements ProcessFactoryInterface
{
    /** @var array<string, PendingProcessFake> */
    private array $fakes = [];

    /** @var PendingProcessFake|null */
    private ?PendingProcessFake $defaultFake = null;

    /** @var list<array{command: list<string>, matched: string|null}> */
    private array $recorded = [];

    private function __construct() {}

    /**
     * Create a new fake factory.
     */
    public static function make(): self
    {
        return new self();
    }

    /**
     * Register a fake for a command pattern.
     *
     * Patterns support `*` wildcards:
     *   - `'npm *'` matches `['npm', 'install']`, `['npm', 'run', 'build']`
     *   - `'git commit *'` matches `['git', 'commit', '-m', 'msg']`
     */
    public function fake(string $pattern, PendingProcessFake|FakeProcess $fake): self
    {
        if ($fake instanceof FakeProcess) {
            $pending = new PendingProcessFake();
            $pending->withOutput($fake->getOutput())
                ->withErrorOutput($fake->getErrorOutput())
                ->withExitCode($fake->getExitCode() ?? 0);
            $this->fakes[$pattern] = $pending;
        } else {
            $this->fakes[$pattern] = $fake;
        }

        return $this;
    }

    /**
     * Set a default fake for unmatched commands.
     */
    public function fakeDefault(PendingProcessFake $fake): self
    {
        $this->defaultFake = $fake;

        return $this;
    }

    /**
     * Create a fake process based on command matching.
     */
    public function create(
        array|string $command,
        ?string $cwd = null,
        ?array $env = null,
        ?string $input = null,
        ?float $timeout = null,
    ): ProcessInterface {
        /** @var list<string> $cmdArray */
        $cmdArray = is_string($command) ? explode(' ', $command) : $command;
        $cmdString = implode(' ', $cmdArray);

        // Find matching pattern
        foreach ($this->fakes as $pattern => $pending) {
            if ($this->matchesPattern($cmdString, $pattern)) {
                $this->recorded[] = ['command' => $cmdArray, 'matched' => $pattern];
                $fake = $pending->build($cmdArray);

                return $fake;
            }
        }

        // Default fake
        if ($this->defaultFake !== null) {
            $this->recorded[] = ['command' => $cmdArray, 'matched' => null];

            return $this->defaultFake->build($cmdArray);
        }

        throw new ProcessException(
            "No fake registered for command: {$cmdString}",
        );
    }

    // ── Assertions ─────────────────────────────────────────────

    /**
     * Assert that a command matching the pattern was executed.
     *
     * @throws ProcessException If the assertion fails.
     */
    public function assertRan(string $pattern): void
    {
        foreach ($this->recorded as $record) {
            $cmdString = implode(' ', $record['command']);

            if ($this->matchesPattern($cmdString, $pattern)) {
                return;
            }
        }

        throw new ProcessException("Expected command matching '{$pattern}' to have been executed, but it was not.");
    }

    /**
     * Assert that no command matching the pattern was executed.
     *
     * @throws ProcessException If the assertion fails.
     */
    public function assertNotRan(string $pattern): void
    {
        foreach ($this->recorded as $record) {
            $cmdString = implode(' ', $record['command']);

            if ($this->matchesPattern($cmdString, $pattern)) {
                throw new ProcessException(
                    "Expected command matching '{$pattern}' NOT to have been executed, but it was.",
                );
            }
        }
    }

    /**
     * Assert no commands were executed at all.
     *
     * @throws ProcessException If any command was recorded.
     */
    public function assertNothingRan(): void
    {
        if ($this->recorded !== []) {
            $count = count($this->recorded);
            throw new ProcessException("Expected no commands to have been executed, but {$count} were.");
        }
    }

    /**
     * Get all recorded command executions.
     *
     * @return list<array{command: list<string>, matched: string|null}>
     */
    public function recorded(): array
    {
        return $this->recorded;
    }

    // ── Internal ───────────────────────────────────────────────

    /**
     * Match a command string against a glob-like pattern.
     */
    private function matchesPattern(string $command, string $pattern): bool
    {
        $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/i';

        return preg_match($regex, $command) === 1;
    }
}
