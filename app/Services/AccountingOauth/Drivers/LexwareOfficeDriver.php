<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;
use App\Models\AccountingOauthConnection;
use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Haufe Lexware Partner API — OAuth 2.1-style: PKCE on authorize, Basic auth on token endpoint.
 *
 * @see https://developers.lexoffice.io/partner/docs/
 */
class LexwareOfficeDriver extends AbstractUnimplementedFormAccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::LexwareOffice;
    }

    protected function oauthConfigKey(): string
    {
        return 'lexware_office';
    }

    /**
     * @return array<string, mixed>
     */
    protected function cfg(): array
    {
        $c = parent::cfg();
        $base = rtrim((string) ($c['authorization_base'] ?? 'https://app.lexoffice.de'), '/');
        $c['authorize_url'] = $base.'/oauth2/authorize';
        $c['token_url'] = $base.'/oauth2/token';

        return $c;
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = $this->cfg();
        $nonce = Str::random(40);
        $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        Session::put($this->sessionKey(), [
            'nonce' => $nonce,
            'company_id' => $company->id,
            'pkce_verifier' => $verifier,
        ]);

        $state = $nonce.'|'.$company->id;
        $query = array_filter([
            'response_type' => 'code',
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect_uri'],
            'state' => $state,
            'scope' => $cfg['scope'] ?? null,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ], fn ($v) => $v !== null && $v !== '');

        return $cfg['authorize_url'].'?'.http_build_query($query);
    }

    public function exchangeCode(string $code, Request $request): array
    {
        $cfg = $this->cfg();
        $session = Session::get($this->sessionKey(), []);
        $verifier = is_array($session) ? ($session['pkce_verifier'] ?? null) : null;
        if (! $verifier) {
            throw new RuntimeException($this->provider()->label().': missing PKCE verifier — retry connect.');
        }

        $body = array_filter([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $cfg['redirect_uri'],
            'code_verifier' => $verifier,
        ], fn ($v) => $v !== null && $v !== '');

        $response = Http::withBasicAuth((string) $cfg['client_id'], (string) $cfg['client_secret'])
            ->asForm()
            ->post($cfg['token_url'], $body);

        if (! $response->successful()) {
            Log::error($this->provider()->value.' token exchange failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 400),
            ]);
            throw new RuntimeException($this->provider()->label().' token exchange failed ('.$response->status().').');
        }

        $data = $response->json();
        $access = $data['access_token'] ?? null;
        if (! $access) {
            throw new RuntimeException($this->provider()->label().': missing access_token.');
        }

        $extra = $this->resolveConnectionContext($access, $data, $request);

        return [
            'access_token' => $access,
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'external_account_id' => $extra['external_account_id'],
            'metadata' => array_merge([
                'connected_at' => now()->toIso8601String(),
            ], $extra['metadata'] ?? []),
        ];
    }

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        if (! $connection->refresh_token) {
            throw new RuntimeException($this->provider()->label().': reconnect required (no refresh token).');
        }

        $cfg = $this->cfg();
        $response = Http::withBasicAuth((string) $cfg['client_id'], (string) $cfg['client_secret'])
            ->asForm()
            ->post($cfg['token_url'], [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->provider()->label().' token refresh failed ('.$response->status().').');
        }

        $data = $response->json();
        $connection->access_token = $data['access_token'] ?? $connection->access_token;
        if (! empty($data['refresh_token'])) {
            $connection->refresh_token = $data['refresh_token'];
        }
        $connection->token_expires_at = isset($data['expires_in'])
            ? now()->addSeconds((int) $data['expires_in'])
            : null;
        $connection->save();
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'lexware_office_voucher_id';
    }
}
