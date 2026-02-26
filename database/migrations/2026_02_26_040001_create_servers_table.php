<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('hostname');
            $table->string('ip_address', 45);
            $table->enum('status', ['online', 'offline', 'maintenance', 'degraded'])->default('online');
            $table->string('os')->nullable();
            $table->unsignedSmallInteger('cpu_cores')->nullable();
            $table->decimal('ram_gb', 8, 2)->nullable();
            $table->decimal('disk_gb', 10, 2)->nullable();
            $table->enum('environment', ['production', 'staging', 'development', 'testing'])->default('production');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servers');
    }
};
