<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('google_integrations', function (Blueprint $table): void {
            $table->boolean('remote_sync_enabled')->default(true)->after('is_connected');
            $table->timestamp('last_drive_sync_at')->nullable()->after('remote_sync_enabled');
            $table->string('last_drive_file_id', 191)->nullable()->after('last_drive_sync_at');
            $table->string('last_drive_modified_time', 64)->nullable()->after('last_drive_file_id');
        });
    }

    public function down(): void
    {
        Schema::table('google_integrations', function (Blueprint $table): void {
            $table->dropColumn([
                'remote_sync_enabled',
                'last_drive_sync_at',
                'last_drive_file_id',
                'last_drive_modified_time',
            ]);
        });
    }
};
