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
            $table->text('custom_client_id')->nullable()->after('google_email');
            $table->text('custom_client_secret')->nullable()->after('custom_client_id');
        });
    }

    public function down(): void
    {
        Schema::table('google_integrations', function (Blueprint $table): void {
            $table->dropColumn(['custom_client_id', 'custom_client_secret']);
        });
    }
};
