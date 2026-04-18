<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('supplier_id')
                ->constrained('customers')->nullOnDelete();
            $table->decimal('net_amount', 20, 4)->nullable()->after('amount');
            $table->decimal('tax_amount', 20, 4)->nullable()->after('net_amount');
            $table->decimal('gross_amount', 20, 4)->nullable()->after('tax_amount');
            $table->json('tax_summary')->nullable()->after('gross_amount');
            $table->unsignedBigInteger('invoice_sequence')->nullable()->after('invoice_number');
            $table->string('buyer_reference', 128)->nullable()->after('invoice_sequence');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn([
                'customer_id', 'net_amount', 'tax_amount', 'gross_amount',
                'tax_summary', 'invoice_sequence', 'buyer_reference',
            ]);
        });
    }
};
