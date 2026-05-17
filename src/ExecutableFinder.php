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
 * Cross-platform binary finder. Searches PATH for executables.
 */
final class ExecutableFinder
{
    /** @var list<string> */
    private static array $extraPaths = [];

    /**
     * Find an executable in the system PATH.
     *
     * @param string      $name    Binary name (e.g. 'php', 'node', 'git').
     * @param string|null $default Fallback path if not found.
     *
     * @return string|null Absolute path to the executable, or null/default.
     */
    public static function find(string $name, ?string $default = null): ?string
    {
        $paths = self::getSearchPaths();

        foreach ($paths as $dir) {
            $fullPath = $dir . DIRECTORY_SEPARATOR . $name;

            if (is_file($fullPath) && is_executable($fullPath)) {
                return $fullPath;
            }
        }

        return $default;
    }

    /**
     * Add extra directories to search.
     *
     * @param list<string> $paths
     */
    public static function addPaths(array $paths): void
    {
        foreach ($paths as $path) {
            self::$extraPaths[] = $path;
        }
    }

    /**
     * Reset extra paths.
     */
    public static function resetPaths(): void
    {
        self::$extraPaths = [];
    }

    /**
     * Find the PHP binary path.
     */
    public static function findPhp(): string
    {
        if (defined('PHP_BINARY')) {
            return PHP_BINARY;
        }

        return self::find('php') ?? 'php';
    }

    /**
     * @return list<string>
     */
    private static function getSearchPaths(): array
    {
        $envPath = getenv('PATH');
        $systemPaths = is_string($envPath) ? explode(':', $envPath) : [];

        return array_merge(self::$extraPaths, $systemPaths);
    }
}
