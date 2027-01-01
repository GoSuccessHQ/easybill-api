<?php

declare(strict_types=1);

/**
 * Keep-alive HTTP/1.1 server on a free local port, run as a separate process.
 *
 * Prints its port, then one line "<connection> <method>" per request received. Every
 * request is answered with `200 {}`, except the one whose number is given as the first
 * argument: its connection is closed without a response.
 */

$dropped = (int) ($argv[1] ?? 0);
$server = stream_socket_server('tcp://127.0.0.1:0');

if ($server === false) {
    exit(1);
}

$address = (string) stream_socket_get_name($server, false);
echo substr($address, (int) strrpos($address, ':') + 1), "\n";

/** @var array<int, resource> $clients */
$clients = [];
$accepted = 0;
$requests = 0;

while (true) {
    $read = [0 => $server] + $clients;
    $write = $except = null;

    if (stream_select($read, $write, $except, 30) < 1) {
        exit(0);
    }

    foreach ($read as $number => $stream) {
        if ($stream === $server) {
            $client = stream_socket_accept($server);

            if ($client !== false) {
                $clients[++$accepted] = $client;
            }

            continue;
        }

        $requestLine = fgets($stream);

        if ($requestLine === false) {
            fclose($stream);
            unset($clients[$number]);

            continue;
        }

        $length = 0;

        while (($line = fgets($stream)) !== false && trim($line) !== '') {
            if (stripos($line, 'content-length:') === 0) {
                $length = (int) trim(substr($line, 15));
            }
        }

        if ($length > 0) {
            stream_get_contents($stream, $length);
        }

        echo $number, ' ', strtok($requestLine, ' '), "\n";

        if (++$requests === $dropped) {
            fclose($stream);
            unset($clients[$number]);

            continue;
        }

        fwrite($stream, "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\nContent-Length: 2\r\n\r\n{}");
    }
}
