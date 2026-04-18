<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portals', function (Blueprint $table) {
            $table->string('invoice_direction', 16)->default('eingang')->after('collector_key');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('invoice_direction', 16)->default('eingang')->after('portal_id');
        });
    }

    public function down(): void
    {
        Schema::table('portals', function (Blueprint $table) {
            $table->dropColumn('invoice_direction');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('invoice_direction');
        });
    }
};
