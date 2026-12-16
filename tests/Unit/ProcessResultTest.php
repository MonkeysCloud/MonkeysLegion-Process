<?php

declare(strict_types=1);

namespace MonkeysLegion\Process\Tests\Unit;

use MonkeysLegion\Process\Exception\ProcessFailedException;
use MonkeysLegion\Process\ProcessResult;
use PHPUnit\Framework\TestCase;

final class ProcessResultTest extends TestCase
{
    public function testSuccessfulResultPreservesCommandAndOutput(): void
    {
        $result = new ProcessResult(['report', 'daily'], 0, "Generated\n", "Using defaults\n");

        self::assertSame(['report', 'daily'], $result->command());
        self::assertSame("Generated\n", $result->output());
        self::assertSame("Using defaults\n", $result->errorOutput());
        self::assertSame(0, $result->exitCode());
        self::assertTrue($result->successful);
        self::assertTrue($result->successful());
        self::assertFalse($result->failed);
        self::assertFalse($result->failed());
        self::assertSame($result, $result->throwIfFailed());
    }

    public function testNonZeroExitCodeMarksFailureEvenWithoutStderr(): void
    {
        $result = new ProcessResult(['report'], 2, '', '');

        self::assertSame(2, $result->exitCode());
        self::assertFalse($result->successful);
        self::assertFalse($result->successful());
        self::assertTrue($result->failed);
        self::assertTrue($result->failed());
    }

    public function testThrowIfFailedCarriesProcessDetails(): void
    {
        $result = new ProcessResult(['report', 'daily'], 3, 'Partial report', 'Missing data');

        try {
            $result->throwIfFailed();
            self::fail('Expected a process failure.');
        } catch (ProcessFailedException $exception) {
            self::assertSame(['report', 'daily'], $exception->getCommand());
            self::assertSame(3, $exception->getProcessExitCode());
            self::assertSame('Partial report', $exception->getProcessOutput());
            self::assertSame('Missing data', $exception->getProcessErrorOutput());
        }
    }
}
