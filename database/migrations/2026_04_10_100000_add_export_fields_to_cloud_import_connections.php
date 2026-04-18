<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cloud_import_connections', function (Blueprint $table) {
            $table->string('export_folder_id')->nullable()->after('root_folder_name');
            $table->string('export_folder_name')->nullable()->after('export_folder_id');
            $table->timestamp('last_export_at')->nullable()->after('last_sync_error');
            $table->text('last_export_error')->nullable()->after('last_export_at');
        });
    }

    public function down(): void
    {
        Schema::table('cloud_import_connections', function (Blueprint $table) {
            $table->dropColumn([
                'export_folder_id',
                'export_folder_name',
                'last_export_at',
                'last_export_error',
            ]);
        });
    }
};
