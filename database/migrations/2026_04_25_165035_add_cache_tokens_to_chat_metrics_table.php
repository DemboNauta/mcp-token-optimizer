<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_metrics', function (Blueprint $table) {
            $table->unsignedInteger('cache_read_input_tokens')->nullable()->after('completion_tokens');
            $table->unsignedInteger('cache_write_input_tokens')->nullable()->after('cache_read_input_tokens');
            $table->unsignedInteger('reasoning_tokens')->nullable()->after('cache_write_input_tokens');
        });
    }

    public function down(): void
    {
        Schema::table('chat_metrics', function (Blueprint $table) {
            $table->dropColumn(['cache_read_input_tokens', 'cache_write_input_tokens', 'reasoning_tokens']);
        });
    }
};
