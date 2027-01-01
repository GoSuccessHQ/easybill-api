<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\Tests\Unit\RateLimit;

use GoSuccess\Easybill\RateLimit\SlidingWindowRateLimiter;
use GoSuccess\Easybill\Tests\Support\FakeClock;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(SlidingWindowRateLimiter::class)]
final class SlidingWindowRateLimiterTest extends TestCase
{
    public function testAllowsRequestsUpToTheLimitWithoutWaiting(): void
    {
        $clock = new FakeClock(1000.0);
        $limiter = new SlidingWindowRateLimiter(maxRequests: 3, windowSeconds: 60.0, clock: $clock);

        $limiter->acquire();
        $limiter->acquire();
        $limiter->acquire();

        self::assertSame([], $clock->sleeps);
        self::assertSame(1000.0, $clock->now());
    }

    public function testBlocksUntilTheOldestRequestLeavesTheWindow(): void
    {
        $clock = new FakeClock(1000.0);
        $limiter = new SlidingWindowRateLimiter(maxRequests: 2, windowSeconds: 60.0, clock: $clock);

        $limiter->acquire();
        $limiter->acquire();
        $limiter->acquire();

        // The third request must wait the full window (60s) before a slot frees up.
        self::assertSame([60.0], $clock->sleeps);
        self::assertSame(1060.0, $clock->now());
    }

    public function testStaysWithinTheLimitOverManyRequests(): void
    {
        $clock = new FakeClock(0.0);
        $limiter = new SlidingWindowRateLimiter(maxRequests: 10, windowSeconds: 60.0, clock: $clock);

        for ($i = 0; $i < 25; ++$i) {
            $limiter->acquire();
        }

        // 25 requests at 10/min: the first 10 are free, the remaining 15 force waits
        // that span at least two further windows.
        self::assertGreaterThanOrEqual(120.0, $clock->totalSlept());
    }

    public function testWaitsNoLongerThanTheWindowWhenTheClockIsSetBack(): void
    {
        $clock = new FakeClock(10_000.0);
        $limiter = new SlidingWindowRateLimiter(maxRequests: 1, windowSeconds: 60.0, clock: $clock);

        $limiter->acquire();
        $clock->adjust(-3600.0);
        $limiter->acquire();

        self::assertSame([60.0], $clock->sleeps);
    }

    public function testKeepsTheSpacingOfEarlierRequestsWhenTheClockIsSetBack(): void
    {
        $clock = new FakeClock(10_000.0);
        $limiter = new SlidingWindowRateLimiter(maxRequests: 2, windowSeconds: 60.0, clock: $clock);

        $limiter->acquire();
        $clock->adjust(20.0);
        $limiter->acquire();
        $clock->adjust(-3600.0);
        $limiter->acquire();
        $limiter->acquire();

        self::assertSame([40.0, 20.0], $clock->sleeps);
    }

    #[TestWith([-5.0])]
    #[TestWith([-3600.0])]
    public function testKeepsTheLimitWhenTheClockIsSetBackDuringTheWait(float $adjustment): void
    {
        $clock = new FakeClock(10_000.0);
        $limiter = new SlidingWindowRateLimiter(maxRequests: 3, windowSeconds: 60.0, clock: $clock);

        $limiter->acquire(); // after 0 s
        $clock->adjust(50.0);
        $limiter->acquire(); // after 50 s
        $clock->adjust(1.0);
        $limiter->acquire(); // after 51 s
        $clock->adjustmentDuringSleep = $adjustment;
        $limiter->acquire(); // after 60 s
        $limiter->acquire(); // after 110 s, when the second request leaves the window
        $limiter->acquire(); // after 111 s

        self::assertEqualsWithDelta([9.0, 50.0, 1.0], $clock->sleeps, 1e-6);
    }

    public function testRejectsInvalidLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SlidingWindowRateLimiter(maxRequests: 0);
    }

    public function testRejectsInvalidWindow(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SlidingWindowRateLimiter(maxRequests: 1, windowSeconds: 0.0);
    }
}
