<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\Tests\Unit\Http;

use GoSuccess\Easybill\Http\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Response::class)]
final class ResponseTest extends TestCase
{
    public function testFindsAHeaderRegardlessOfTheCaseItWasStoredIn(): void
    {
        $response = new Response(429, headers: ['Content-Type' => 'text/html', 'Retry-After' => '30']);

        self::assertSame('30', $response->header('retry-after'));
        self::assertSame('30', $response->header('RETRY-AFTER'));
    }

    public function testReturnsAnEmptyStringForAnAbsentHeader(): void
    {
        self::assertSame('', new Response(200, headers: ['Content-Type' => 'text/html'])->header('Retry-After'));
    }
}
