<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;
use App\Models\AccountingOauthConnection;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\AccountingOauth\Contracts\AccountingOauthDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * OAuth2 authorization-code + refresh using application/x-www-form-urlencoded token endpoints.
 */
abstract class AbstractFormOAuth2AccountingDriver implements AccountingOauthDriver
{
    abstract public function provider(): AccountingOauthProvider;

    abstract public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string;

    abstract public function invoiceMetadataPushedKey(): string;

    /** @return non-empty-string */
    abstract protected function oauthConfigKey(): string;

    public function sessionKey(): string
    {
        return 'acct_oauth_'.$this->provider()->value;
    }

    protected function cfg(): array
    {
        return config('accounting_oauth.'.$this->oauthConfigKey(), []);
    }

    public function appConfigured(): bool
    {
        $c = $this->cfg();

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null);
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = $this->cfg();
        $nonce = Str::random(40);
        Session::put($this->sessionKey(), [
            'nonce' => $nonce,
            'company_id' => $company->id,
        ]);
        $state = $nonce.'|'.$company->id;
        $query = array_filter([
            'response_type' => 'code',
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect_uri'],
            'state' => $state,
            'scope' => $cfg['scope'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return $cfg['authorize_url'].'?'.http_build_query($query);
    }

    public function exchangeCode(string $code, Request $request): array
    {
        $cfg = $this->cfg();
        $response = Http::asForm()->post($cfg['token_url'], $this->tokenExchangeFormParams($code, 'authorization_code'));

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

    /**
     * @return array<string, string>
     */
    protected function tokenExchangeFormParams(string $codeOrRefresh, string $grantType): array
    {
        $cfg = $this->cfg();
        $base = [
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'grant_type' => $grantType,
        ];
        if ($grantType === 'authorization_code') {
            return array_merge($base + [
                'code' => $codeOrRefresh,
                'redirect_uri' => $cfg['redirect_uri'],
            ], $this->tokenExchangeFormExtras($grantType));
        }

        return array_merge($base + [
            'refresh_token' => $codeOrRefresh,
        ], $this->tokenExchangeFormExtras($grantType));
    }

    /**
     * @return array<string, string>
     */
    protected function tokenExchangeFormExtras(string $grantType): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $tokenResponse
     * @return array{external_account_id: string, metadata?: array<string, mixed>}
     */
    abstract protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array;

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        if (! $connection->refresh_token) {
            throw new RuntimeException($this->provider()->label().': reconnect required (no refresh token).');
        }

        $cfg = $this->cfg();
        $response = Http::asForm()->post($cfg['token_url'], $this->tokenExchangeFormParams($connection->refresh_token, 'refresh_token'));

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

    public function ensureValidToken(AccountingOauthConnection $connection): void
    {
        $expires = $connection->token_expires_at;
        if ($expires && $expires->isAfter(now()->addMinutes(2))) {
            return;
        }

        $this->refreshToken($connection);
    }
}
