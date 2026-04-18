<?php

namespace App\Models;

use App\Enums\AccountingOauthProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingOauthConnection extends Model
{
    protected $fillable = [
        'company_id',
        'provider',
        'external_account_id',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'provider' => AccountingOauthProvider::class,
            'token_expires_at' => 'datetime',
            'metadata' => 'array',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
