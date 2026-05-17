<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Enum;

/**
 * POSIX signal constants as a typed enum.
 */
enum Signal: int
{
    case SIGHUP    = 1;
    case SIGINT    = 2;
    case SIGQUIT   = 3;
    case SIGKILL   = 9;
    case SIGUSR1   = 10;
    case SIGUSR2   = 12;
    case SIGTERM   = 15;
    case SIGSTOP   = 19;
    case SIGCONT   = 18;
    case SIGCHLD   = 17;

    /**
     * Human-readable label for the signal.
     */
    public function label(): string
    {
        return match ($this) {
            self::SIGHUP  => 'Hangup',
            self::SIGINT  => 'Interrupt',
            self::SIGQUIT => 'Quit',
            self::SIGKILL => 'Kill',
            self::SIGUSR1 => 'User-defined 1',
            self::SIGUSR2 => 'User-defined 2',
            self::SIGTERM => 'Terminate',
            self::SIGSTOP => 'Stop',
            self::SIGCONT => 'Continue',
            self::SIGCHLD => 'Child terminated',
        };
    }

    /**
     * Whether the signal can be caught/handled by the process.
     */
    public function isCatchable(): bool
    {
        return $this !== self::SIGKILL && $this !== self::SIGSTOP;
    }
}
