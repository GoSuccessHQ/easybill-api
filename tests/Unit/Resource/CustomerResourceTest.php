<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\Tests\Unit\Resource;

use GoSuccess\Easybill\Client;
use GoSuccess\Easybill\ClientConfig;
use GoSuccess\Easybill\Http\Response;
use GoSuccess\Easybill\Resource\CustomerResource;
use GoSuccess\Easybill\Tests\Support\MockHttpClient;
use GoSuccess\Easybill\Tests\Support\SpyRateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CustomerResource::class)]
final class CustomerResourceTest extends TestCase
{
    public function testTransferSepaMandateKeepsTheCustomerId(): void
    {
        $http = new MockHttpClient(
            new Response(200, '{"customer_id":4711,"payment_provider_mandate_status":"pending"}'),
        );
        $client = new Client(new ClientConfig(token: 'secret'), $http, new SpyRateLimiter());

        $customer = $client->customers->transferSepaMandate(4711);

        self::assertSame(4711, $customer->id);
        self::assertSame('pending', $customer->paymentProviderMandateStatus);
    }
}
