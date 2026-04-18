<?php

namespace App\Services\Collectors\Contracts;

use App\Data\CollectedInvoice;
use App\Enums\Country;
use App\Enums\InvoiceDirection;
use App\Enums\PortalCategory;
use App\Models\Portal;
use Carbon\Carbon;
use Illuminate\Support\Collection;

interface CollectorContract
{
    public function key(): string;

    public function name(): string;

    public function country(): Country;

    public function category(): PortalCategory;

    /**
     * Credential keys required in the portal configuration (e.g. email, password).
     *
     * @return list<string>
     */
    public function requiredCredentialKeys(): array;

    /**
     * Suggested default when creating a portal (Eingang = expense/payable, Ausgang = sales/receivable).
     * The portal stores the definitive value in {@see \App\Models\Portal::$invoice_direction}.
     */
    public function defaultInvoiceDirection(): InvoiceDirection;

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection;
}
