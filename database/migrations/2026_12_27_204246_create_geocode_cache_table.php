<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geocode_cache', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->char('address_hash', 64);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('provider');
            $table->string('display_name')->nullable();
            $table->dateTime('fetched_at');
            $table->timestamps();
            $table->unique(['company_id', 'address_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geocode_cache');
    }
};
