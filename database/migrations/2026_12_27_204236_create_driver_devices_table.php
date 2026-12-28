<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('paired_at');
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip_address', 45)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'driver_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_devices');
    }
};
