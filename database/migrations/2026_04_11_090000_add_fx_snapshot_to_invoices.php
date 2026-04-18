<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('base_currency_code', 3)->nullable()->after('currency_code');
            $table->decimal('base_amount', 20, 4)->nullable()->after('base_currency_code');
            $table->decimal('fx_rate', 20, 10)->nullable()->after('base_amount');
            $table->date('fx_rate_date')->nullable()->after('fx_rate');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['base_currency_code', 'base_amount', 'fx_rate', 'fx_rate_date']);
        });
    }
};
