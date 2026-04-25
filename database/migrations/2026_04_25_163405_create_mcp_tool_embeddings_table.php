<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_tool_embeddings', function (Blueprint $table) {
            $table->string('tool_class')->primary();
            $table->string('name');
            $table->text('description');
            $table->json('document');
            $table->string('content_hash', 64)->index();
            $table->json('embedding');
            $table->string('provider');
            $table->string('model');
            $table->unsignedInteger('dimensions');
            $table->timestamp('embedded_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_tool_embeddings');
    }
};
