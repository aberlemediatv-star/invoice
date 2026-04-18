<?php

namespace App\Services\AccountingOauth;

use App\Enums\AccountingOauthProvider;
use App\Services\AccountingOauth\Contracts\AccountingOauthDriver;
use App\Services\AccountingOauth\Drivers\AcumaticaDriver;
use App\Services\AccountingOauth\Drivers\AirwallexDriver;
use App\Services\AccountingOauth\Drivers\BexioDriver;
use App\Services\AccountingOauth\Drivers\D365BusinessCentralDriver;
use App\Services\AccountingOauth\Drivers\ExactOnlineDriver;
use App\Services\AccountingOauth\Drivers\FattureInCloudDriver;
use App\Services\AccountingOauth\Drivers\FortnoxDriver;
use App\Services\AccountingOauth\Drivers\FreshBooksDriver;
use App\Services\AccountingOauth\Drivers\FreeAgentDriver;
use App\Services\AccountingOauth\Drivers\HoldedDriver;
use App\Services\AccountingOauth\Drivers\InvoicedDriver;
use App\Services\AccountingOauth\Drivers\LexwareOfficeDriver;
use App\Services\AccountingOauth\Drivers\MoneybirdDriver;
use App\Services\AccountingOauth\Drivers\MyobDriver;
use App\Services\AccountingOauth\Drivers\OdooDriver;
use App\Services\AccountingOauth\Drivers\PennylaneDriver;
use App\Services\AccountingOauth\Drivers\QuadernoDriver;
use App\Services\AccountingOauth\Drivers\SageAccountingDriver;
use App\Services\AccountingOauth\Drivers\TeamleaderDriver;
use App\Services\AccountingOauth\Drivers\TipaltiDriver;
use App\Services\AccountingOauth\Drivers\TwinfieldDriver;
use App\Services\AccountingOauth\Drivers\VismaEaccountingDriver;
use App\Services\AccountingOauth\Drivers\WaveDriver;
use App\Services\AccountingOauth\Drivers\XeroDriver;
use App\Services\AccountingOauth\Drivers\ZohoBooksDriver;

class AccountingOauthDriverResolver
{
    public function resolve(AccountingOauthProvider $provider): AccountingOauthDriver
    {
        return match ($provider) {
            AccountingOauthProvider::Xero => app(XeroDriver::class),
            AccountingOauthProvider::ZohoBooks => app(ZohoBooksDriver::class),
            AccountingOauthProvider::FreshBooks => app(FreshBooksDriver::class),
            AccountingOauthProvider::FreeAgent => app(FreeAgentDriver::class),
            AccountingOauthProvider::Moneybird => app(MoneybirdDriver::class),
            AccountingOauthProvider::Bexio => app(BexioDriver::class),
            AccountingOauthProvider::Wave => app(WaveDriver::class),
            AccountingOauthProvider::ExactOnline => app(ExactOnlineDriver::class),
            AccountingOauthProvider::Holded => app(HoldedDriver::class),
            AccountingOauthProvider::Fortnox => app(FortnoxDriver::class),
            AccountingOauthProvider::Pennylane => app(PennylaneDriver::class),
            AccountingOauthProvider::VismaEaccounting => app(VismaEaccountingDriver::class),
            AccountingOauthProvider::SageAccounting => app(SageAccountingDriver::class),
            AccountingOauthProvider::Teamleader => app(TeamleaderDriver::class),
            AccountingOauthProvider::Myob => app(MyobDriver::class),
            AccountingOauthProvider::Twinfield => app(TwinfieldDriver::class),
            AccountingOauthProvider::D365BusinessCentral => app(D365BusinessCentralDriver::class),
            AccountingOauthProvider::FattureInCloud => app(FattureInCloudDriver::class),
            AccountingOauthProvider::Odoo => app(OdooDriver::class),
            AccountingOauthProvider::Invoiced => app(InvoicedDriver::class),
            AccountingOauthProvider::Acumatica => app(AcumaticaDriver::class),
            AccountingOauthProvider::Quaderno => app(QuadernoDriver::class),
            AccountingOauthProvider::Tipalti => app(TipaltiDriver::class),
            AccountingOauthProvider::Airwallex => app(AirwallexDriver::class),
            AccountingOauthProvider::LexwareOffice => app(LexwareOfficeDriver::class),
        };
    }
}
