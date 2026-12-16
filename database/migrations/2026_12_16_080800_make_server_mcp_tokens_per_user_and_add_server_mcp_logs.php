<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('server_mcp_tokens', function (Blueprint $table): void {
            $table->unique(['server_id', 'user_id']);
            $table->unique('token_hash');
        });

        Schema::table('server_mcp_tokens', function (Blueprint $table): void {
            $table->dropUnique(['server_id']);
        });

        Schema::create('server_mcp_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->string('tool', 100);
            $table->unsignedBigInteger('site_id')->nullable();
            $table->json('arguments');
            $table->string('status', 20);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['server_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_mcp_logs');

        Schema::table('server_mcp_tokens', function (Blueprint $table): void {
            $table->unique('server_id');
        });

        Schema::table('server_mcp_tokens', function (Blueprint $table): void {
            $table->dropUnique(['server_id', 'user_id']);
            $table->dropUnique(['token_hash']);
        });
    }
};
