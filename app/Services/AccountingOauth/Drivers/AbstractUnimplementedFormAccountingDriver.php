<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Models\AccountingOauthConnection;
use App\Models\Invoice;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * OAuth2 (form token endpoint) with connection + refresh; invoice push left to a follow-up.
 */
abstract class AbstractUnimplementedFormAccountingDriver extends AbstractFormOAuth2AccountingDriver
{
    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        return [
            'external_account_id' => 'default',
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        throw new RuntimeException(__('Invoice push to :platform is not implemented yet. OAuth connection works; extend the driver when your API mapping is ready.', [
            'platform' => $this->provider()->label(),
        ]));
    }
}
