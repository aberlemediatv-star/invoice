<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['company_id', 'invoice_number', 'issued_at'], 'inv_dup_check');
            $table->index(['company_id', 'retention_until'], 'inv_retention');
        });

        Schema::table('portals', function (Blueprint $table) {
            $table->index(['is_active', 'next_run_at'], 'portals_due');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('inv_dup_check');
            $table->dropIndex('inv_retention');
        });

        Schema::table('portals', function (Blueprint $table) {
            $table->dropIndex('portals_due');
        });
    }
};
