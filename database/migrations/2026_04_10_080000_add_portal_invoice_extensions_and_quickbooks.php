<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portals', function (Blueprint $table) {
            $table->timestamp('next_run_at')->nullable()->after('last_run_at');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('duplicate_of_id')->nullable()->after('portal_id')->constrained('invoices')->nullOnDelete();
            $table->date('retention_until')->nullable()->after('due_at');
        });

        Schema::create('quickbooks_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('realm_id')->nullable()->index();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'realm_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quickbooks_connections');

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('duplicate_of_id');
            $table->dropColumn('retention_until');
        });

        Schema::table('portals', function (Blueprint $table) {
            $table->dropColumn('next_run_at');
        });
    }
};
