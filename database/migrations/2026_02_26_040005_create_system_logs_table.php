<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->enum('level', ['emergency', 'critical', 'error', 'warning', 'notice', 'info', 'debug'])->default('info');
            $table->string('source');
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamp('logged_at')->useCurrent();
            $table->index(['server_id', 'level', 'logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_logs');
    }
};
