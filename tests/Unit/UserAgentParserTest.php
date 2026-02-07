<?php

declare(strict_types=1);

namespace UntangleDev\LaravelSessions\Tests\Unit;

use UntangleDev\LaravelSessions\Support\UserAgentParser;
use UntangleDev\LaravelSessions\Tests\TestCase;

class UserAgentParserTest extends TestCase
{
    public function test_it_parses_browser_and_os(): void
    {
        $ua = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36';
        $parser = new UserAgentParser();

        $this->assertSame('Chrome 121.0.0.0 on macOS 14.2', $parser->parse($ua));
    }

    public function test_it_handles_unknown_user_agent(): void
    {
        $parser = new UserAgentParser();

        $this->assertSame('Unknown device', $parser->parse(null));
    }

    public function test_it_falls_back_to_single_value(): void
    {
        $ua = 'Mozilla/5.0 (X11; Linux x86_64)';
        $parser = new UserAgentParser();

        $this->assertSame('Linux', $parser->parse($ua));
    }
}
