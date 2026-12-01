<?php

namespace App\Support;

use App\Models\EmailSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Shared Graph client-credentials token (cached across Inbox / SharePoint / Mailer).
 */
final class MicrosoftGraphToken
{
    public static function accessToken(): string
    {
        $config = EmailSetting::graphConfig();
        $tenantId = (string) ($config['tenant_id'] ?? '');
        $clientId = (string) ($config['client_id'] ?? '');
        $clientSecret = (string) ($config['client_secret'] ?? '');

        if ($tenantId === '' || $clientId === '' || $clientSecret === '') {
            throw new RuntimeException('Microsoft 365 OAuth is not configured in System settings.');
        }

        $cacheKey = 'vio:graph:token:'.hash('sha256', $tenantId.'|'.$clientId);

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $tokenResponse = Http::asForm()
            ->timeout(HttpTimeouts::short())
            ->post("https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token", [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'scope' => 'https://graph.microsoft.com/.default',
                'grant_type' => 'client_credentials',
            ]);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Failed to get Microsoft Graph token: '.$tokenResponse->body());
        }

        $accessToken = (string) ($tokenResponse->json('access_token') ?? '');
        if ($accessToken === '') {
            throw new RuntimeException('Microsoft Graph token response did not include access_token.');
        }

        $expiresIn = max(60, (int) ($tokenResponse->json('expires_in') ?? 3600));
        Cache::put($cacheKey, $accessToken, now()->addSeconds($expiresIn - 60));

        return $accessToken;
    }
}
