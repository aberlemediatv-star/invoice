<?php

namespace App\Services\CloudImport;

use App\Models\CloudImportConnection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudTokenManager
{
    public function ensureValidAccessToken(CloudImportConnection $connection): void
    {
        $expires = $connection->token_expires_at;

        if ($expires && $expires->isAfter(now()->addMinutes(2))) {
            return;
        }

        if (! $connection->refresh_token) {
            throw new RuntimeException('Cloud connection access token is expired/unknown and no refresh token is stored; reconnect required.');
        }

        $provider = $connection->provider;
        $clientId = config("cloud_import.client_ids.$provider");
        $clientSecret = config("cloud_import.client_secrets.$provider");

        if (! $clientId || ! $clientSecret) {
            throw new RuntimeException("Missing OAuth client config for [$provider].");
        }

        $tokenUrl = config("cloud_import.providers.$provider.token_url");

        $response = Http::asForm()->post($tokenUrl, match ($provider) {
            'google_drive' => [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'refresh_token' => $connection->refresh_token,
                'grant_type' => 'refresh_token',
            ],
            'dropbox' => [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
            ],
            'onedrive' => [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'refresh_token' => $connection->refresh_token,
                'grant_type' => 'refresh_token',
                'scope' => implode(' ', config('cloud_import.providers.onedrive.scopes', [])),
            ],
            'box' => [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
            ],
            default => throw new RuntimeException("Unknown provider [$provider]"),
        });

        if (! $response->successful()) {
            throw new RuntimeException('Token refresh failed: '.$response->body());
        }

        $data = $response->json();
        $connection->access_token = $data['access_token'];
        if (isset($data['refresh_token'])) {
            $connection->refresh_token = $data['refresh_token'];
        }
        $expiresIn = $data['expires_in'] ?? null;
        $connection->token_expires_at = $expiresIn ? now()->addSeconds((int) $expiresIn) : null;
        $connection->save();
    }
}
