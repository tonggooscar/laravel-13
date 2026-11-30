<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use Closure;
use hisorange\BrowserDetect\Facade as Browser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogVisitorAccess
{
    /**
     * Handle an incoming request and record visitor access details.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('_boost/*')) {
            $this->recordAccess($request);
        }

        return $next($request);
    }

    /**
     * Detect client metadata with hisorange/browser-detect and store the access log.
     */
    private function recordAccess(Request $request): void
    {
        try {
            $detected = Browser::parse((string) ($request->userAgent() ?? ''));
            $isBot = $detected->isBot();
            $deviceType = trim($detected->deviceType()) ?: 'Unknown';
            $deviceModel = trim($detected->deviceModel());

            $device = ($deviceModel !== '' && strcasecmp($deviceModel, 'Unknown') !== 0)
                ? "{$deviceType} ({$deviceModel})"
                : $deviceType;

            AccessLog::query()->create([
                'ip_address' => $request->ip(),
                'is_bot' => $isBot,
                'user_type' => $isBot ? 'Bot' : 'User',
                'browser' => substr(trim($detected->browserName()) ?: 'Unknown', 0, 191),
                'device' => substr($device, 0, 191),
                'os' => substr(trim($detected->platformName()) ?: 'Unknown', 0, 191),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Failed to record visitor access log.', [
                'ip' => $request->ip(),
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
