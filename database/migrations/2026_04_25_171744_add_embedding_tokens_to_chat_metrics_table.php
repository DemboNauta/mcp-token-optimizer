<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chat_metrics', function (Blueprint $table) {
            $table->unsignedInteger('embedding_tokens')->nullable()->after('completion_tokens');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_metrics', function (Blueprint $table) {
            $table->dropColumn('embedding_tokens');
        });
    }
};
