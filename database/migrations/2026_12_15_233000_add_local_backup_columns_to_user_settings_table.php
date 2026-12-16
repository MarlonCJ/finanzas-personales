<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_settings', function (Blueprint $table): void {
            $table->boolean('auto_backup_enabled')->default(true)->after('onboarding_completed_at');
            $table->string('local_backup_directory', 255)->nullable()->after('auto_backup_enabled');
            $table->timestamp('last_local_backup_at')->nullable()->after('local_backup_directory');
        });
    }

    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'auto_backup_enabled',
                'local_backup_directory',
                'last_local_backup_at',
            ]);
        });
    }
};
