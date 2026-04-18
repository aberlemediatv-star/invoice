<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(1);
            $table->string('description');
            $table->decimal('quantity', 12, 4)->default(1);
            $table->string('unit_code', 8)->default('C62');
            $table->decimal('unit_price', 20, 4);
            $table->decimal('tax_rate_percent', 5, 2)->default(0);
            $table->string('tax_category', 4)->default('S');
            $table->decimal('line_total', 20, 4);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
    }
};
