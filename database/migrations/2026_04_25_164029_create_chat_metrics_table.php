<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_metrics', function (Blueprint $table) {
            $table->id();
            $table->uuid('conversation_id')->index();
            $table->string('mode', 16)->index();
            $table->unsignedInteger('tools_count');
            $table->unsignedInteger('tools_schema_chars');
            $table->unsignedInteger('tools_schema_token_estimate');
            $table->unsignedInteger('latency_ms');
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->json('selected_tools')->nullable();
            $table->json('scored_tools')->nullable();
            $table->string('message_excerpt', 500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_metrics');
    }
};
