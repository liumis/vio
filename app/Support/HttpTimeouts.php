<?php

namespace App\Support;

/**
 * Central outbound HTTP / PHP timeouts (seconds) from config/vio.php.
 */
final class HttpTimeouts
{
    public static function short(): int
    {
        return max(1, (int) config('vio.timeouts.short', 120));
    }

    public static function default(): int
    {
        return max(1, (int) config('vio.timeouts.default', 300));
    }

    public static function long(): int
    {
        return max(1, (int) config('vio.timeouts.long', 600));
    }

    public static function php(): int
    {
        return max(1, (int) config('vio.timeouts.php', 600));
    }

    /**
     * Cloudflare / edge-facing Livewire ticks (Find-driver poll). Stay under ~100s gateway.
     */
    public static function edge(): int
    {
        return max(1, (int) config('vio.timeouts.edge', 45));
    }

    /**
     * Extend PHP execution for a long Livewire / Artisan action (e.g. Read emails Fetch).
     */
    public static function extendPhpRuntime(): void
    {
        $seconds = self::php();
        @ini_set('max_execution_time', (string) $seconds);
        @ini_set('default_socket_timeout', (string) self::long());
        @set_time_limit($seconds);
    }

    /**
     * Cap this request so Cloudflare does not 504 (Find-driver poll / afterResponse).
     * Temporarily lowers config timeouts used by Graph/Wheelsys/OCR Http clients.
     */
    public static function boundForEdge(): void
    {
        $seconds = self::edge();
        $socket = max(5, min(20, $seconds - 5));
        @ini_set('max_execution_time', (string) $seconds);
        @ini_set('default_socket_timeout', (string) $socket);
        @set_time_limit($seconds);

        // Snapshot then cap — Http clients read these on each call.
        config([
            'vio.timeouts.short' => min((int) config('vio.timeouts.short', 120), $socket),
            'vio.timeouts.default' => min((int) config('vio.timeouts.default', 300), $socket),
            'vio.timeouts.long' => min((int) config('vio.timeouts.long', 600), $socket),
            'vio.timeouts.php' => $seconds,
        ]);
    }
}
