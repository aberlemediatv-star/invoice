<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuchhaltungsbutlerConnection extends Model
{
    protected $fillable = [
        'company_id',
        'api_client',
        'api_secret',
        'api_key',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'api_client' => 'encrypted',
            'api_secret' => 'encrypted',
            'api_key' => 'encrypted',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
