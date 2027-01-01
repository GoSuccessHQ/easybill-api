<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\Tests\Unit\Exception;

use GoSuccess\Easybill\Exception\ApiException;
use GoSuccess\Easybill\Exception\RateLimitException;
use GoSuccess\Easybill\Exception\ValidationException;
use GoSuccess\Easybill\Http\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ApiException::class)]
#[CoversClass(RateLimitException::class)]
final class ApiExceptionTest extends TestCase
{
    public function testBuildsValidationExceptionWithDetailMessage(): void
    {
        $exception = ApiException::fromResponse(new Response(422, '{"message":"name is required"}'));

        self::assertInstanceOf(ValidationException::class, $exception);
        self::assertSame(422, $exception->statusCode);
        self::assertStringContainsString('name is required', $exception->getMessage());
    }

    public function testBuildsRateLimitExceptionWithRetryAfter(): void
    {
        $exception = ApiException::fromResponse(new Response(429, '', ['retry-after' => '30']));

        self::assertInstanceOf(RateLimitException::class, $exception);
        self::assertSame(30, $exception->retryAfter);
    }

    public function testFallsBackToGenericApiExceptionForUnknownStatus(): void
    {
        $exception = ApiException::fromResponse(new Response(500, 'Internal Server Error'));

        self::assertSame(ApiException::class, $exception::class);
        self::assertSame(500, $exception->statusCode);
    }

    public function testParsesNumericRetryAfter(): void
    {
        self::assertSame(45, RateLimitException::parseRetryAfter('45'));
    }

    public function testParsesEmptyRetryAfterAsNull(): void
    {
        self::assertNull(RateLimitException::parseRetryAfter(''));
    }

    public function testWorksWithoutUndeclaredExtensions(): void
    {
        $process = proc_open(
            [
                \PHP_BINARY,
                '-d',
                'display_errors=1',
                '-d',
                'disable_functions=mb_substr,ctype_digit',
                __DIR__ . '/../../Support/errors-without-optional-extensions.php',
            ],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);

        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        proc_close($process);

        self::assertSame("easybill API request failed with HTTP 400: Bad Request\n30\n", $output);
    }

    public function testShortensALongBodyWithoutSplittingCharacters(): void
    {
        $exception = ApiException::fromResponse(new Response(400, str_repeat('ü', 600)));

        self::assertStringEndsWith(': ' . str_repeat('ü', 500), $exception->getMessage());
    }

    public function testReplacesInvalidUtf8InTheMessage(): void
    {
        $exception = ApiException::fromResponse(new Response(400, "Ung\xFCltig: ü"));

        self::assertStringEndsWith(': Ung?ltig: ü', $exception->getMessage());
    }
}
