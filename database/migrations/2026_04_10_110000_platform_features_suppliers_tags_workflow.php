<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('tax_id')->nullable()->index();
            $table->string('country_code', 2)->nullable();
            $table->string('email')->nullable();
            $table->json('address')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'name']);
        });

        Schema::create('cost_centers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 96);
            $table->timestamps();

            $table->unique(['company_id', 'slug']);
        });

        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('portal_id')->constrained('suppliers')->nullOnDelete();
            $table->foreignId('cost_center_id')->nullable()->after('supplier_id')->constrained('cost_centers')->nullOnDelete();
            $table->string('payment_status', 32)->default('unpaid')->after('status');
            $table->string('workflow_state', 32)->default('approved')->after('payment_status');
            $table->timestamp('paid_at')->nullable()->after('due_at');
        });

        Schema::create('invoice_tag', function (Blueprint $table) {
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['invoice_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_tag');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropConstrainedForeignId('cost_center_id');
            $table->dropColumn(['payment_status', 'workflow_state', 'paid_at']);
        });
        Schema::dropIfExists('company_user');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('cost_centers');
        Schema::dropIfExists('suppliers');
    }
};
