<?php

namespace App\Services\CloudImport;

use App\Models\CloudImportConnection;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class CloudOAuthService
{
    public function redirectUrl(string $provider, User $user, int $companyId): string
    {
        $cfg = config("cloud_import.providers.$provider");
        $clientId = config("cloud_import.client_ids.$provider");

        if (! $cfg || ! $clientId) {
            throw new RuntimeException("Cloud import is not configured for [$provider]. Set CLOUD_IMPORT_* env keys.");
        }

        $state = Str::random(40);
        [$verifier, $challenge] = $this->pkcePair();

        Session::put('cloud_import_oauth', [
            'state' => $state,
            'provider' => $provider,
            'user_id' => $user->id,
            'company_id' => $companyId,
            'code_verifier' => $verifier,
        ]);

        $redirectUri = route('cloud-import.callback', ['provider' => $provider], true);

        $query = [
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ];

        if ($provider === 'google_drive') {
            $query['scope'] = implode(' ', $cfg['scopes']);
            $query['access_type'] = 'offline';
            $query['prompt'] = 'consent';
            $query['include_granted_scopes'] = 'true';
        } elseif ($provider === 'onedrive') {
            $query['scope'] = implode(' ', $cfg['scopes']);
            $query['response_mode'] = 'query';
        } elseif ($provider === 'dropbox') {
            $query['token_access_type'] = 'offline';
            if (! empty($cfg['scopes'])) {
                $query['scope'] = implode(' ', $cfg['scopes']);
            }
        } elseif ($provider === 'box') {
            $query['scope'] = implode(' ', $cfg['scopes'] ?? []);
        }

        if ($cfg['uses_pkce'] ?? false) {
            $query['code_challenge'] = $challenge;
            $query['code_challenge_method'] = 'S256';
        }

        return $cfg['auth_url'].'?'.http_build_query($query);
    }

    /**
     * @return array{connection: CloudImportConnection}
     */
    public function handleCallback(string $provider, string $code, string $state): array
    {
        $session = Session::get('cloud_import_oauth');

        if (! $session || ! hash_equals((string) ($session['state'] ?? ''), $state)) {
            throw new RuntimeException('Invalid OAuth state.');
        }

        if (! hash_equals((string) ($session['provider'] ?? ''), $provider)) {
            throw new RuntimeException('Provider mismatch.');
        }

        Session::forget('cloud_import_oauth');

        $tokenUrl = config("cloud_import.providers.$provider.token_url");
        $clientId = config("cloud_import.client_ids.$provider");
        $clientSecret = config("cloud_import.client_secrets.$provider");
        $redirectUri = route('cloud-import.callback', ['provider' => $provider], true);

        $body = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $clientId,
        ];

        if ($clientSecret) {
            $body['client_secret'] = $clientSecret;
        }

        if (config("cloud_import.providers.$provider.uses_pkce")) {
            $body['code_verifier'] = $session['code_verifier'];
        }

        $response = Http::asForm()->post($tokenUrl, $body);

        if (! $response->successful()) {
            throw new RuntimeException('Token exchange failed: '.$response->body());
        }

        $data = $response->json();
        $access = $data['access_token'] ?? null;

        if (! $access) {
            throw new RuntimeException('No access token in response.');
        }

        $expiresIn = $data['expires_in'] ?? null;

        $root = match ($provider) {
            'dropbox' => '',
            'google_drive' => 'root',
            'onedrive' => 'root',
            'box' => '0',
            default => '',
        };

        $connection = CloudImportConnection::query()->updateOrCreate(
            [
                'company_id' => $session['company_id'],
                'provider' => $provider,
            ],
            [
                'user_id' => $session['user_id'],
                'access_token' => $access,
                'refresh_token' => $data['refresh_token'] ?? null,
                'token_expires_at' => $expiresIn ? now()->addSeconds((int) $expiresIn) : null,
                'root_folder_id' => $root,
                'root_folder_name' => '/',
                'status' => 'active',
                'last_sync_error' => null,
            ]
        );

        return ['connection' => $connection];
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function pkcePair(): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return [$verifier, $challenge];
    }
}
