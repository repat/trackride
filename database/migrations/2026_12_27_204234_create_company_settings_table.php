<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('customer_visibility_default', ['private', 'queue', 'eta', 'live'])->default('queue');
            $table->boolean('live_location_enabled')->default(true);
            $table->boolean('show_driver_name')->default(false);
            $table->boolean('location_history_enabled')->default(false);
            $table->unsignedInteger('location_retention_days')->default(7);
            $table->unsignedInteger('tracking_link_ttl_hours')->nullable();
            $table->unsignedInteger('default_service_duration_minutes')->default(30);
            $table->unsignedInteger('default_travel_buffer_minutes')->default(10);
            $table->string('contact_phone')->nullable();
            $table->string('contact_url')->nullable();
            $table->string('map_tile_url')->nullable();
            $table->boolean('geocoding_enabled')->default(false);
            $table->boolean('mail_enabled')->default(false);
            $table->string('mail_host')->nullable();
            $table->unsignedInteger('mail_port')->default(587);
            $table->enum('mail_encryption', ['tls', 'ssl', 'none'])->default('tls');
            $table->string('mail_username')->nullable();
            $table->text('mail_password')->nullable();
            $table->string('mail_from_address')->nullable();
            $table->string('mail_from_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
