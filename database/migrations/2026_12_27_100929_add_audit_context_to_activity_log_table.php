<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('activitylog.database_connection'))->table(config('activitylog.table_name'), function (Blueprint $table): void {
            $table->uuid('request_id')->nullable()->after('batch_uuid')->index();
            $table->string('ip_address', 45)->nullable()->after('request_id');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->text('url')->nullable()->after('user_agent');
            $table->string('method', 10)->nullable()->after('url');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::connection(config('activitylog.database_connection'))->table(config('activitylog.table_name'), function (Blueprint $table): void {
            $table->dropIndex(['request_id']);
            $table->dropIndex(['created_at']);
            $table->dropColumn(['request_id', 'ip_address', 'user_agent', 'url', 'method']);
        });
    }
};
