<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Unit;

use UntangleDev\LaravelSessions\Support\IpSubnet;
use UntangleDev\LaravelSessions\Tests\TestCase;

class IpSubnetTest extends TestCase
{
    public function test_it_normalizes_ipv4(): void
    {
        $this->assertSame('192.168.1.0/24', IpSubnet::normalize('192.168.1.42'));
    }

    public function test_it_normalizes_ipv6(): void
    {
        $this->assertSame('2001:db8:85a3:0::/64', IpSubnet::normalize('2001:db8:85a3:0:0:8a2e:370:7334'));
    }

    public function test_it_handles_invalid_ip(): void
    {
        $this->assertSame('unknown', IpSubnet::normalize('not-an-ip'));
    }
}
