<?php

namespace App\Models;

use App\Enums\InvoiceDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[SearchUsingPrefix(['invoice_number', 'supplier_name'])]
class Invoice extends Model
{
    use LogsActivity;
    use Searchable;

    /**
     * @var array<string, string>
     */
    protected $attributes = [
        'payment_status' => 'unpaid',
        'workflow_state' => 'approved',
    ];

    protected $fillable = [
        'company_id',
        'portal_id',
        'invoice_direction',
        'supplier_id',
        'cost_center_id',
        'duplicate_of_id',
        'customer_id',
        'supplier_name',
        'invoice_number',
        'invoice_sequence',
        'buyer_reference',
        'issued_at',
        'due_at',
        'paid_at',
        'amount',
        'net_amount',
        'tax_amount',
        'gross_amount',
        'tax_summary',
        'currency_code',
        'base_currency_code',
        'base_amount',
        'fx_rate',
        'fx_rate_date',
        'status',
        'payment_status',
        'workflow_state',
        'einvoice_format',
        'content_hash',
        'pdf_path',
        'xml_path',
        'metadata',
        'retention_until',
    ];

    protected function casts(): array
    {
        return [
            'invoice_direction' => InvoiceDirection::class,
            'issued_at' => 'date',
            'due_at' => 'date',
            'paid_at' => 'datetime',
            'retention_until' => 'date',
            'amount' => 'decimal:4',
            'net_amount' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'gross_amount' => 'decimal:4',
            'tax_summary' => 'array',
            'base_amount' => 'decimal:4',
            'fx_rate' => 'decimal:10',
            'fx_rate_date' => 'date',
            'metadata' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'payment_status', 'workflow_state', 'status',
                'amount', 'invoice_number', 'supplier_name',
                'issued_at', 'due_at', 'currency_code', 'invoice_direction',
            ])
            ->logOnlyDirty();
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'invoice_number' => $this->invoice_number,
            'supplier_name' => $this->supplier_name,
            'currency_code' => $this->currency_code,
            'issued_at' => $this->issued_at?->toDateString(),
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function portal(): BelongsTo
    {
        return $this->belongsTo(Portal::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'duplicate_of_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'invoice_tag');
    }

    public function getCounterpartyNameAttribute(): ?string
    {
        return $this->supplier_name;
    }
}
