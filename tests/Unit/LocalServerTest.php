<?php

namespace Tests\Unit;

use App\Support\LocalServer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class LocalServerTest extends TestCase
{
    public function test_options_accept_an_explicit_port_and_a_read_only_check(): void
    {
        $this->assertSame(['port' => 8090, 'check' => true, 'setup' => true], LocalServer::options(['--port=8090', '--check']));
        $this->assertSame(['port' => 8088, 'check' => false, 'setup' => false], LocalServer::options(['--port', '8088', '--no-setup']));
        $this->assertSame(8081, LocalServer::options([])['port']);
    }

    public function test_invalid_ports_are_rejected(): void
    {
        foreach (['--port=abc', '--port=80', '--port=65536', '--port=-1', '--port=8081&echo'] as $argument) {
            try {
                LocalServer::options([$argument]);
                $this->fail('Invalid port accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_busy_port_is_skipped_without_interrupting_the_existing_service(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $error);
        $this->assertNotFalse($socket);
        try {
            $address = stream_socket_get_name($socket, false);
            $port = (int) substr(strrchr($address, ':'), 1);
            if ($port === 65535) {
                $this->markTestSkipped('Ephemeral port is the highest allowed port.');
            }
            $available = LocalServer::availablePort($port);
            $this->assertGreaterThan($port, $available);
            $this->assertLessThanOrEqual(min($port + 19, 65535), $available);
            $this->assertSame($address, stream_socket_get_name($socket, false));
        } finally {
            fclose($socket);
        }
    }
}
