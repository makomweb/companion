<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI\Tool;

use App\AI\Tool\CurrentTime;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CurrentTimeTest extends TestCase
{
    #[Test]
    public function it_reads_the_time_at_each_invocation(): void
    {
        $tool = new CurrentTime();

        $first = $tool()->getText();
        sleep(1);
        $second = $tool()->getText();

        self::assertNotSame($first, $second);
    }

    #[Test]
    public function it_supports_an_injected_time_for_deterministic_tests(): void
    {
        $tool = new CurrentTime(new \DateTimeImmutable('2026-12-18T13:01:47+01:00'));

        self::assertSame('2026-12-18T13:01:47+01:00', $tool()->getText());
    }
}
