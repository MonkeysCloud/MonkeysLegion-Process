<?php

declare(strict_types=1);

namespace MonkeysLegion\Process\Tests\Unit;

use MonkeysLegion\Process\Exception\ProcessException;
use MonkeysLegion\Process\Testing\FakeProcess;
use MonkeysLegion\Process\Testing\FakeProcessFactory;
use PHPUnit\Framework\TestCase;

final class FakeProcessFactoryTest extends TestCase
{
    public function testMatchTakesPrecedenceOverDefaultAndBothAreRecorded(): void
    {
        $factory = FakeProcessFactory::make()
            ->fake('report *', FakeProcess::success('Generated'))
            ->fakeDefault(FakeProcess::create()->withOutput('Fallback'));
        self::assertSame([], $factory->recorded());

        $matched = $factory->create(['report', 'daily'])->run();
        $fallback = $factory->create('summary weekly')->run();

        self::assertSame('Generated', $matched->output());
        self::assertSame('Fallback', $fallback->output());
        self::assertSame(['summary', 'weekly'], $fallback->command());
        self::assertSame([
            ['command' => ['report', 'daily'], 'matched' => 'report *'],
            ['command' => ['summary', 'weekly'], 'matched' => null],
        ], $factory->recorded());
    }

    public function testUnregisteredCommandWithoutDefaultFails(): void
    {
        $factory = FakeProcessFactory::make()
            ->fake('report *', FakeProcess::success());

        $this->expectException(ProcessException::class);
        $this->expectExceptionMessage('No fake registered for command: summary weekly');

        $factory->create(['summary', 'weekly']);
    }
}
