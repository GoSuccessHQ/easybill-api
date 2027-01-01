<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\Tests\Unit\Http;

use GoSuccess\Easybill\Exception\TransportException;
use GoSuccess\Easybill\Http\CurlHttpClient;
use GoSuccess\Easybill\Http\Method;
use GoSuccess\Easybill\Http\Request;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlHttpClient::class)]
final class CurlHttpClientTest extends TestCase
{
    /** @var resource|null */
    private $process;

    /** @var resource|null */
    private $output;

    private string $baseUri = '';

    protected function tearDown(): void
    {
        $this->stopServer();
    }

    /**
     * @return iterable<string, array{Method}>
     */
    public static function writingMethods(): iterable
    {
        yield 'POST' => [Method::Post];
        yield 'PUT' => [Method::Put];
        yield 'DELETE' => [Method::Delete];
    }

    #[DataProvider('writingMethods')]
    public function testSendsAWriteOnlyOnceWhenTheConnectionDropsWithoutAResponse(Method $method): void
    {
        $this->startServer(droppedRequest: 2);
        $client = new CurlHttpClient(5.0, 5.0);
        $client->send(new Request(Method::Get, "{$this->baseUri}/customers"));

        $failed = false;

        try {
            $client->send(new Request($method, "{$this->baseUri}/documents", body: '{"type":"INVOICE"}'));
        } catch (TransportException) {
            $failed = true;
        }

        self::assertSame(['1 GET', "2 {$method->value}"], $this->stopServer());
        self::assertTrue($failed, 'The caller must learn that the outcome of the write is unknown.');
    }

    public function testReusesTheConnectionForReads(): void
    {
        $this->startServer();
        $client = new CurlHttpClient(5.0, 5.0);
        $client->send(new Request(Method::Get, "{$this->baseUri}/customers"));
        $client->send(new Request(Method::Get, "{$this->baseUri}/customers"));

        self::assertSame(['1 GET', '1 GET'], $this->stopServer());
    }

    private function startServer(int $droppedRequest = 0): void
    {
        $process = proc_open(
            [\PHP_BINARY, __DIR__ . '/../../Support/connection-dropping-server.php', (string) $droppedRequest],
            [1 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);

        $this->process = $process;
        $this->output = $pipes[1];
        $this->baseUri = 'http://127.0.0.1:' . trim((string) fgets($this->output));
    }

    /**
     * @return list<string> The requests the server received, as "<connection> <method>".
     */
    private function stopServer(): array
    {
        if ($this->process === null || $this->output === null) {
            return [];
        }

        proc_terminate($this->process);
        $log = trim((string) stream_get_contents($this->output));
        fclose($this->output);
        proc_close($this->process);
        $this->process = $this->output = null;

        return $log === '' ? [] : explode("\n", $log);
    }
}
