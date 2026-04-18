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

class WaveDriver implements AccountingOauthDriver
{
    private const GQL = 'https://gql.waveapps.com/graphql/public';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Wave;
    }

    public function sessionKey(): string
    {
        return 'acct_oauth_wave';
    }

    public function appConfigured(): bool
    {
        $c = config('accounting_oauth.wave', []);

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null);
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = config('accounting_oauth.wave');
        $nonce = Str::random(40);
        Session::put($this->sessionKey(), [
            'nonce' => $nonce,
            'company_id' => $company->id,
        ]);
        $state = $nonce.'|'.$company->id;

        return $cfg['authorize_url'].'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect_uri'],
            'state' => $state,
        ]);
    }

    public function exchangeCode(string $code, Request $request): array
    {
        $cfg = config('accounting_oauth.wave');
        $response = Http::asJson()->post($cfg['token_url'], [
            'grant_type' => 'authorization_code',
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'code' => $code,
            'redirect_uri' => $cfg['redirect_uri'],
        ]);

        if (! $response->successful()) {
            Log::error('Wave token failed', ['status' => $response->status(), 'body' => Str::limit($response->body(), 400)]);
            throw new RuntimeException('Wave token exchange failed ('.$response->status().').');
        }

        $data = $response->json();
        $access = $data['access_token'] ?? null;
        if (! $access) {
            throw new RuntimeException('Wave: missing access_token.');
        }

        $businessId = $this->waveFirstBusinessId($access);
        if (! $businessId) {
            throw new RuntimeException('Wave: no business found for this account.');
        }

        return [
            'access_token' => $access,
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'external_account_id' => $businessId,
            'metadata' => [
                'connected_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        $cfg = config('accounting_oauth.wave');
        if (! $connection->refresh_token) {
            throw new RuntimeException('Wave: reconnect required.');
        }

        $response = Http::asJson()->post($cfg['token_url'], [
            'grant_type' => 'refresh_token',
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'refresh_token' => $connection->refresh_token,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Wave token refresh failed ('.$response->status().').');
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

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $businessId = $connection->external_account_id;
        $amount = round((float) ($invoice->amount ?? 0), 2);
        $desc = Str::limit(($invoice->supplier_name ?? '').' — '.$invoice->invoice_number, 500, '');

        $mutation = <<<'GQL'
mutation ($input: MoneyTransactionCreateInput!) {
  moneyTransactionCreate(input: $input) {
    didSucceed
    inputErrors { path message code }
    transaction { id }
  }
}
GQL;

        $variables = [
            'input' => [
                'businessId' => $businessId,
                'amount' => (string) $amount,
                'currencyCode' => $invoice->currency_code ?: 'USD',
                'date' => $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'description' => $desc,
            ],
        ];

        $resp = Http::withToken($connection->access_token)
            ->acceptJson()
            ->post(self::GQL, [
                'query' => $mutation,
                'variables' => $variables,
            ]);

        if (! $resp->successful()) {
            Log::error('Wave GraphQL HTTP failed', ['body' => Str::limit($resp->body(), 600)]);
            throw new RuntimeException('Wave GraphQL failed ('.$resp->status().').');
        }

        $payload = $resp->json('data.moneyTransactionCreate', []);
        if (($payload['didSucceed'] ?? false) !== true) {
            $err = $payload['inputErrors'][0]['message'] ?? $resp->body();
            throw new RuntimeException('Wave: '.$err);
        }

        $id = $payload['transaction']['id'] ?? null;
        if (! $id) {
            throw new RuntimeException('Wave: missing transaction id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'wave_money_transaction_id';
    }

    private function waveFirstBusinessId(string $accessToken): ?string
    {
        $query = <<<'GQL'
query {
  businesses {
    edges {
      node {
        id
        name
      }
    }
  }
}
GQL;

        $resp = Http::withToken($accessToken)->acceptJson()->post(self::GQL, ['query' => $query]);
        if (! $resp->successful()) {
            return null;
        }

        return $resp->json('data.businesses.edges.0.node.id');
    }
}
