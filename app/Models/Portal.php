<?php

namespace App\Models;

use App\Enums\InvoiceDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Portal extends Model
{
    use LogsActivity;

    protected $fillable = [
        'company_id',
        'collector_key',
        'invoice_direction',
        'display_name',
        'is_active',
        'last_run_at',
        'next_run_at',
        'schedule_cron',
        'credentials_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'invoice_direction' => InvoiceDirection::class,
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
            'credentials_encrypted' => 'encrypted:array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['display_name', 'is_active', 'collector_key', 'invoice_direction'])->logOnlyDirty();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
