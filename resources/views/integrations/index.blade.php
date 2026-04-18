<x-app-layout>
    <x-slot name="header">
        <h2 class="ui-page-title">
            {{ __('Integrations') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-5xl space-y-8 sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif
            @if (session('status'))
                <div class="ui-alert-success">{{ session('status') }}</div>
            @endif

            @if (! $hasCurrentCompany)
                <div class="rounded-xl border border-amber-200/80 bg-amber-50/90 px-5 py-4 text-sm text-amber-950 shadow-sm">
                    <p class="font-medium">{{ __('Select a company first (Companies).') }}</p>
                    <p class="mt-1 text-amber-900/90">{{ __('OAuth connections and invoice pushes use your active company. CSV downloads from this page also need a current company.') }}</p>
                    <a href="{{ route('companies.index') }}" wire:navigate class="mt-3 inline-flex text-sm font-medium text-brand-700 underline decoration-brand-300 underline-offset-2 transition hover:text-brand-800">
                        {{ __('Companies') }} →
                    </a>
                </div>
            @endif

            <p class="text-sm text-slate-600">
                {{ __('Connect accounting platforms, export CSV files for desktop software, and manage server-side API credentials from one place.') }}
            </p>

            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('OAuth accounting APIs (push)') }}</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'xero']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="xero" alt="Xero" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Xero</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Push supplier and customer invoices via the Xero Accounting API (ACCPAY / ACCREC).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'zoho_books']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="zoho_books" alt="Zoho Books" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Zoho Books</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: vendor bills in Zoho Books (global Zoho cloud).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'freshbooks']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="freshbooks" alt="FreshBooks" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">FreshBooks</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: expenses / supplier costs to your FreshBooks business.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'freeagent']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="freeagent" alt="FreeAgent" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">FreeAgent</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: bills to FreeAgent (UK-focused cloud accounting).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'moneybird']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="moneybird" alt="Moneybird" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Moneybird</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: purchase invoices to a Moneybird administration (NL/EU).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'bexio']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="bexio" alt="Bexio" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Bexio</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: purchase bills via Bexio 4.0 (CH).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'wave']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="wave" alt="Wave" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Wave</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: Wave money transactions (GraphQL, US/CA).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'exact_online']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="exact_online" alt="Exact Online" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Exact Online</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: Exact purchase entries (EU, region-specific host).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'holded']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="holded" alt="Holded" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Holded</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: Holded purchase documents (ES).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'fortnox']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="fortnox" alt="Fortnox" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Fortnox</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: Fortnox supplier invoices (SE).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'pennylane']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="pennylane" alt="Pennylane" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Pennylane</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: Pennylane supplier master (FR; extend to full invoice import in Pennylane).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'visma_eaccounting']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="visma_eaccounting" alt="Visma eAccounting" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Visma eAccounting</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: Visma supplier invoices (Nordics).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'sage_accounting']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="sage_accounting" alt="Sage Accounting" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Sage Accounting</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: Sage Business Cloud Accounting purchase invoices (UKI).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'lexware_office']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="lexware_office" alt="Lexware Office" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Lexware Office</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Haufe Lexware Partner API (OAuth + PKCE): connect cloud Lexware Office for voucher / document automation.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'teamleader']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="teamleader" alt="Teamleader Focus" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Teamleader Focus</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth push: sync supplier as a Teamleader company (CRM).') }}</p>
                        </div>
                    </a>
                </div>

                <h3 class="mt-10 mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Further global platforms (OAuth)') }}</h3>
                <p class="mb-3 text-xs text-slate-500">{{ __('Additional enterprise and regional systems: OAuth connection is supported; invoice push API mapping can be added per platform.') }}</p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'myob']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="myob" alt="MYOB Business" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">MYOB Business</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Australia & New Zealand: MYOB Business API (online company files).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'twinfield']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="twinfield" alt="Twinfield" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Twinfield</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Wolters Kluwer cloud accounting (Benelux, UK, and connected markets).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'd365_business_central']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="d365_business_central" alt="Dynamics 365 Business Central" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Dynamics 365 Business Central</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Microsoft cloud ERP for SMB; Azure AD OAuth and Business Central web services.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'fatture_in_cloud']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="fatture_in_cloud" alt="Fatture in Cloud" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Fatture in Cloud</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Italian electronic invoicing and compliance (TeamSystem).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'odoo']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="odoo" alt="Odoo" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Odoo</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Open-source ERP and Odoo Online: configure OAuth URLs for your instance or identity provider.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'invoiced']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="invoiced" alt="Invoiced" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Invoiced</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('US-focused billing and AR automation (Invoiced.com API).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'acumatica']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="acumatica" alt="Acumatica" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Acumatica</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Cloud ERP: OpenID Connect against your Acumatica identity endpoint.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'quaderno']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="quaderno" alt="Quaderno" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Quaderno</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Global tax calculation, invoicing, and compliance APIs.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'tipalti']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="tipalti" alt="Tipalti" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Tipalti</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Accounts payable automation and global payables (Tipalti API).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.accounting.index', ['provider' => 'airwallex']) }}" wire:navigate class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="airwallex" alt="Airwallex" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Airwallex</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Global treasury and payouts: partner OAuth for embedded finance.') }}</p>
                        </div>
                    </a>
                </div>
            </div>

            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Live sync & APIs') }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('integrations.quickbooks.index') }}" wire:navigate
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="quickbooks" alt="QuickBooks" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">QuickBooks Online</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('OAuth connection and push invoices to QuickBooks Online (Intuit cloud API). For QuickBooks Desktop, use the CSV export on the invoice list (local import).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('integrations.buchhaltungsbutler.index') }}" wire:navigate
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="buchhaltungsbutler" alt="BuchhaltungsButler" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">BuchhaltungsButler</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('HTTP API: upload invoice PDFs as receipts (Belege) with your Mandant credentials.') }}</p>
                        </div>
                    </a>
                </div>
            </div>

            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('CSV & file exports') }}</h3>
                <p class="mb-3 text-xs text-slate-500">{{ __('You can append from and to (YYYY-MM-DD) as query parameters to limit by invoice date.') }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('exports.invoices.accounting', ['format' => 'sage']) }}"
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="sage" alt="Sage" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Sage</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Download a Sage-style supplier invoice CSV (flat gross amounts). Import into Sage 50 / Sage Business Cloud workflows.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('exports.invoices.accounting', ['format' => 'sage_intacct']) }}"
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="sage_intacct" alt="Sage Intacct" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Sage Intacct</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Spreadsheet-friendly CSV for Sage Intacct AP / purchase imports.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('exports.invoices.accounting', ['format' => 'sage_50']) }}"
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="sage_50" alt="Sage 50" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Sage 50 Accounts</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('UK Sage 50–oriented purchase CSV (adjust mapping in Sage on import).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('exports.invoices.accounting', ['format' => 'sage_200']) }}"
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="sage_200" alt="Sage 200" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Sage 200 / 200cloud</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Creditor invoice flat file for Sage 200 spreadsheet or migration tools.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('exports.invoices.accounting', ['format' => 'lexware']) }}"
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="lexware" alt="Lexware" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">Lexware</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('German column layout for Lexware / Haufe Lexware Office creditor invoice lists (CSV).') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('exports.invoices.accounting', ['format' => 'quickbooks_desktop']) }}"
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="quickbooks_desktop" alt="QuickBooks Desktop" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">QuickBooks Desktop</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('CSV for local QuickBooks (Desktop) import — map columns when importing bills or journal templates.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('exports.invoices.datev') }}"
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="datev" alt="DATEV" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">DATEV</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('DATEV-style export for your tax advisor or transfer to DATEV-compatible tools.') }}</p>
                        </div>
                    </a>
                    <a href="{{ route('invoices.index') }}" wire:navigate
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="more_formats" :alt="__('More formats on invoice list')" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">{{ __('More formats on invoice list') }}</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('lexoffice, Xero, FreeAgent, Moneybird, bexio, universal — from the invoices page export menu.') }}</p>
                        </div>
                    </a>
                </div>
            </div>

            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Cloud & credentials') }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('cloud-import.index') }}" wire:navigate
                       class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <x-integration-card-logo icon="cloud_import" :alt="__('Cloud import')" />
                        <div class="min-w-0 flex-1">
                            <div class="text-base font-semibold text-slate-900">{{ __('Cloud import') }}</div>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Dropbox, Google Drive, OneDrive, Box — OAuth and folder sync.') }}</p>
                        </div>
                    </a>
                    @if($isAdmin)
                        <a href="{{ route('admin.integration-api-keys') }}" wire:navigate
                           class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                            <x-integration-card-logo icon="server_credentials" :alt="__('Server & OAuth credentials')" />
                            <div class="min-w-0 flex-1">
                                <div class="text-base font-semibold text-slate-900">{{ __('Server & OAuth credentials') }}</div>
                                <p class="mt-2 text-sm text-slate-600">{{ __('QuickBooks app keys, cloud import client IDs, mail, Scout, R2, and other encrypted admin settings.') }}</p>
                            </div>
                        </a>
                        <a href="{{ route('admin.translation-modules') }}" wire:navigate
                           class="ui-card flex gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                            <x-integration-card-logo :alt="__('Admin: translation modules')" fallback="TL" />
                            <div class="min-w-0 flex-1">
                                <div class="text-base font-semibold text-slate-900">{{ __('Admin: translation modules') }}</div>
                                <p class="mt-2 text-sm text-slate-600">{{ __('Edit JSON translation files by module and locale. Core uses lang/{locale}.json; feature modules use lang/modules/{slug}/{locale}.json.') }}</p>
                            </div>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
