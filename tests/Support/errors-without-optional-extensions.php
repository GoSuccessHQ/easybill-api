<?php

declare(strict_types=1);

/**
 * Prints how error responses are reported. Run as a separate process with the functions
 * of undeclared extensions disabled. Uses its own class loader, because Composer's one
 * would load polyfills of the development dependencies.
 */

use GoSuccess\Easybill\Exception\ApiException;
use GoSuccess\Easybill\Exception\RateLimitException;
use GoSuccess\Easybill\Http\Response;

spl_autoload_register(static function (string $class): void {
    require __DIR__ . '/../../src/' . strtr(substr($class, strlen('GoSuccess\Easybill\\')), '\\', '/') . '.php';
});

echo ApiException::fromResponse(new Response(400, 'Bad Request'))->getMessage(), "\n";
echo RateLimitException::parseRetryAfter('30'), "\n";
