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
            $table->string('auto_backup_frequency', 20)->default('daily')->after('auto_backup_enabled');
            $table->unsignedSmallInteger('auto_backup_retention')->default(10)->after('auto_backup_frequency');
        });
    }

    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'auto_backup_frequency',
                'auto_backup_retention',
            ]);
        });
    }
};
