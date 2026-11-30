<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use Database\Seeders\VoucherSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VoucherSeeder::class);
    }

    public function test_desktop_visitor_access_is_logged_with_hisorange_details(): void
    {
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_USER_AGENT' => $userAgent,
        ])->get('/');

        $response->assertStatus(200);

        $log = AccessLog::query()->first();
        $this->assertNotNull($log);
        $this->assertSame('203.0.113.10', $log->ip_address);
        $this->assertFalse($log->is_bot);
        $this->assertSame('User', $log->user_type);
        $this->assertStringContainsString('Chrome', (string) $log->browser);
        $this->assertSame('Desktop', $log->device);
        $this->assertStringContainsString('Windows', (string) $log->os);
        $this->assertNotNull($log->created_at);
        $this->assertNotNull($log->updated_at);
    }

    public function test_mobile_visitor_access_is_logged_with_mobile_device_and_os(): void
    {
        $userAgent = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';

        $this->withServerVariables([
            'REMOTE_ADDR' => '198.51.100.42',
            'HTTP_USER_AGENT' => $userAgent,
        ])->get('/')->assertStatus(200);

        $log = AccessLog::query()->first();
        $this->assertNotNull($log);
        $this->assertSame('198.51.100.42', $log->ip_address);
        $this->assertFalse($log->is_bot);
        $this->assertSame('User', $log->user_type);
        $this->assertStringContainsString('Safari', (string) $log->browser);
        $this->assertStringContainsString('Mobile', (string) $log->device);
        $this->assertStringContainsString('iOS', (string) $log->os);
    }

    public function test_bot_visitor_access_is_logged_as_bot(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '66.249.66.1',
            'HTTP_USER_AGENT' => 'Googlebot/2.1 (+http://www.google.com/bot.html)',
        ])->get('/')->assertStatus(200);

        $log = AccessLog::query()->first();
        $this->assertNotNull($log);
        $this->assertSame('66.249.66.1', $log->ip_address);
        $this->assertTrue($log->is_bot);
        $this->assertSame('Bot', $log->user_type);
        $this->assertNotEmpty($log->browser);
        $this->assertNotEmpty($log->device);
        $this->assertNotEmpty($log->os);
    }

    public function test_every_web_access_creates_a_new_access_log_row(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.1',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/127.0',
        ])->get('/')->assertStatus(200);

        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.2',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Chrome/126.0.0.0 Mobile Safari/537.36',
        ])->get('/')->assertStatus(200);

        $this->assertSame(2, AccessLog::query()->count());
    }
}
