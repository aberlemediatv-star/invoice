<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('name');
            $table->string('address_line1')->nullable()->after('legal_name');
            $table->string('address_line2')->nullable()->after('address_line1');
            $table->string('postal_code', 20)->nullable()->after('address_line2');
            $table->string('city')->nullable()->after('postal_code');
            $table->string('state')->nullable()->after('city');
            $table->string('vat_id', 64)->nullable()->after('state');
            $table->string('tax_number', 64)->nullable()->after('vat_id');
            $table->string('registration_number', 64)->nullable()->after('tax_number');
            $table->string('iban', 34)->nullable()->after('registration_number');
            $table->string('bic', 11)->nullable()->after('iban');
            $table->string('phone', 32)->nullable()->after('bic');
            $table->string('billing_email')->nullable()->after('phone');
            $table->string('website')->nullable()->after('billing_email');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'legal_name', 'address_line1', 'address_line2', 'postal_code',
                'city', 'state', 'vat_id', 'tax_number', 'registration_number',
                'iban', 'bic', 'phone', 'billing_email', 'website',
            ]);
        });
    }
};
