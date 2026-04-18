<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CloudImportConnection extends Model
{
    protected $fillable = [
        'user_id',
        'company_id',
        'provider',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'root_folder_id',
        'root_folder_name',
        'export_folder_id',
        'export_folder_name',
        'status',
        'last_sync_at',
        'last_sync_error',
        'last_export_at',
        'last_export_error',
        'sync_cursor',
    ];

    protected function casts(): array
    {
        return [
            'token_expires_at' => 'datetime',
            'last_sync_at' => 'datetime',
            'last_export_at' => 'datetime',
            'sync_cursor' => 'array',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
