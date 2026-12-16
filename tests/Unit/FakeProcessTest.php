<?php

declare(strict_types=1);

namespace MonkeysLegion\Process\Tests\Unit;

use MonkeysLegion\Process\Enum\ProcessStatus;
use MonkeysLegion\Process\Exception\ProcessFailedException;
use MonkeysLegion\Process\Testing\FakeProcess;
use PHPUnit\Framework\TestCase;

final class FakeProcessTest extends TestCase
{
    public function testRunDeliversConfiguredOutputOnEachStream(): void
    {
        $fake = FakeProcess::create()
            ->withOutput("Partial report\n")
            ->withErrorOutput("Missing data\n")
            ->withExitCode(3)
            ->build(['report', 'daily']);
        $chunks = [];

        $result = $fake->run(static function (string $stream, string $chunk) use (&$chunks): void {
            $chunks[] = [$stream, $chunk];
        });

        self::assertSame([
            ['stdout', "Partial report\n"],
            ['stderr', "Missing data\n"],
        ], $chunks);
        self::assertSame(['report', 'daily'], $result->command());
        self::assertSame("Partial report\n", $result->output());
        self::assertSame("Missing data\n", $result->errorOutput());
        self::assertSame(3, $result->exitCode());
        self::assertSame(ProcessStatus::Terminated, $fake->getStatus());
    }

    public function testStartAndWaitUpdateFakeStatus(): void
    {
        $fake = FakeProcess::success('Complete');

        self::assertSame(ProcessStatus::Ready, $fake->getStatus());
        self::assertFalse($fake->isRunning());
        self::assertSame($fake, $fake->start());
        self::assertSame(ProcessStatus::Running, $fake->getStatus());
        self::assertTrue($fake->isRunning());

        $result = $fake->wait();

        self::assertSame(ProcessStatus::Terminated, $fake->getStatus());
        self::assertFalse($fake->isRunning());
        self::assertTrue($result->successful());
        self::assertSame('Complete', $result->output());
    }

    public function testMustRunThrowsForConfiguredFailure(): void
    {
        $fake = FakeProcess::failure('Missing data', 3);

        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage('Missing data');

        $fake->mustRun();
    }
}
