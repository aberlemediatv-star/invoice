<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->string('base_code', 3);
            $table->string('quote_code', 3);
            $table->decimal('rate', 20, 10);
            $table->date('rate_date');
            $table->string('source')->default('frankfurter');
            $table->timestamps();

            $table->unique(['base_code', 'quote_code', 'rate_date'], 'exchange_rates_pair_date_unique');
            $table->index(['base_code', 'quote_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
