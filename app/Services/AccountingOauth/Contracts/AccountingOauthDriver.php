<?php

namespace App\Services\AccountingOauth\Contracts;

use App\Enums\AccountingOauthProvider;
use App\Models\AccountingOauthConnection;
use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Http\Request;

interface AccountingOauthDriver
{
    public function provider(): AccountingOauthProvider;

    public function sessionKey(): string;

    public function appConfigured(): bool;

    public function connectAuthorizationUrl(Company $company): string;

    /**
     * @return array{access_token: string, refresh_token: ?string, expires_in: ?int, external_account_id: string, metadata: array<string, mixed>}
     */
    public function exchangeCode(string $code, Request $request): array;

    public function refreshToken(AccountingOauthConnection $connection): void;

    public function ensureValidToken(AccountingOauthConnection $connection): void;

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string;

    public function invoiceMetadataPushedKey(): string;
}
