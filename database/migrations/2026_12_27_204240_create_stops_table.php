<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('address_line');
            $table->string('postal_code');
            $table->string('city');
            $table->char('country_code', 2)->default('DE');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('geocode_status', ['not_geocoded', 'geocoded', 'pinned', 'manual', 'failed'])->default('not_geocoded');
            $table->dateTime('geocoded_at')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedInteger('service_duration_minutes')->default(30);
            $table->unsignedInteger('buffer_minutes')->default(0);
            $table->enum('visibility_mode', ['private', 'queue', 'eta', 'live'])->nullable();
            $table->dateTime('window_start_at')->nullable();
            $table->dateTime('window_end_at')->nullable();
            $table->enum('status', ['pending', 'en_route', 'arrived', 'in_service', 'completed', 'skipped', 'cancelled'])->default('pending');
            $table->dateTime('arrived_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('skipped_at')->nullable();
            $table->foreignId('acted_by_device_id')->nullable()->constrained('driver_devices')->nullOnDelete();
            $table->timestamps();
            $table->unique(['route_id', 'position']);
            $table->index(['company_id', 'route_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stops');
    }
};
