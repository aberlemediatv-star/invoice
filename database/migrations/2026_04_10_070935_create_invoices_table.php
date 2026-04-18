<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portal_id')->nullable()->constrained()->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->string('invoice_number');
            $table->date('issued_at');
            $table->date('due_at')->nullable();
            $table->decimal('amount', 20, 4)->nullable();
            $table->string('currency_code', 3);
            $table->string('status')->default('received');
            $table->string('einvoice_format')->nullable();
            $table->string('content_hash', 64)->nullable()->index();
            $table->string('pdf_path')->nullable();
            $table->string('xml_path')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
