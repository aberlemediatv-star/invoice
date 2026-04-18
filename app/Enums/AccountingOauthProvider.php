<?php

namespace App\Enums;

/**
 * OAuth-based accounting platforms with invoice / bill push support.
 */
enum AccountingOauthProvider: string
{
    case Xero = 'xero';
    case ZohoBooks = 'zoho_books';
    case FreshBooks = 'freshbooks';
    case FreeAgent = 'freeagent';
    case Moneybird = 'moneybird';
    case Bexio = 'bexio';
    case Wave = 'wave';
    case ExactOnline = 'exact_online';
    case Holded = 'holded';
    case Fortnox = 'fortnox';
    case Pennylane = 'pennylane';
    case VismaEaccounting = 'visma_eaccounting';
    case SageAccounting = 'sage_accounting';
    case Teamleader = 'teamleader';
    case Myob = 'myob';
    case Twinfield = 'twinfield';
    case D365BusinessCentral = 'd365_business_central';
    case FattureInCloud = 'fatture_in_cloud';
    case Odoo = 'odoo';
    case Invoiced = 'invoiced';
    case Acumatica = 'acumatica';
    case Quaderno = 'quaderno';
    case Tipalti = 'tipalti';
    case Airwallex = 'airwallex';
    case LexwareOffice = 'lexware_office';

    public function label(): string
    {
        return match ($this) {
            self::Xero => 'Xero',
            self::ZohoBooks => 'Zoho Books',
            self::FreshBooks => 'FreshBooks',
            self::FreeAgent => 'FreeAgent',
            self::Moneybird => 'Moneybird',
            self::Bexio => 'Bexio',
            self::Wave => 'Wave',
            self::ExactOnline => 'Exact Online',
            self::Holded => 'Holded',
            self::Fortnox => 'Fortnox',
            self::Pennylane => 'Pennylane',
            self::VismaEaccounting => 'Visma eAccounting',
            self::SageAccounting => 'Sage Accounting',
            self::Teamleader => 'Teamleader Focus',
            self::Myob => 'MYOB Business',
            self::Twinfield => 'Twinfield',
            self::D365BusinessCentral => 'Dynamics 365 Business Central',
            self::FattureInCloud => 'Fatture in Cloud',
            self::Odoo => 'Odoo',
            self::Invoiced => 'Invoiced',
            self::Acumatica => 'Acumatica',
            self::Quaderno => 'Quaderno',
            self::Tipalti => 'Tipalti',
            self::Airwallex => 'Airwallex',
            self::LexwareOffice => 'Lexware Office (Partner API)',
        };
    }

    /**
     * @return list<string>
     */
    public static function routeValues(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public static function tryFromRoute(string $value): ?self
    {
        return self::tryFrom($value);
    }
}
