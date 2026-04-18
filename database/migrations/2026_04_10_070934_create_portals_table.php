<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('collector_key');
            $table->string('display_name');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->string('schedule_cron')->nullable();
            $table->text('credentials_encrypted')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'collector_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portals');
    }
};
