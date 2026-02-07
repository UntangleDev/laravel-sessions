<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('laravel-sessions.tables.metadata', 'session_metadata'), function (Blueprint $table) {
            $table->timestamp('anomaly_detected_at')->nullable()->after('trusted_until');
            $table->unsignedInteger('anomaly_count')->default(0)->after('anomaly_detected_at');
        });
    }

    public function down(): void
    {
        Schema::table(config('laravel-sessions.tables.metadata', 'session_metadata'), function (Blueprint $table) {
            $table->dropColumn(['anomaly_detected_at', 'anomaly_count']);
        });
    }
};
