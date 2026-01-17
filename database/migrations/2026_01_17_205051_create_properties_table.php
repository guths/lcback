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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('process')->nullable();
            $table->string('property_type');
            $table->string('auction_type');
            $table->string('payment_method')->nullable();
            $table->string('occupation_status')->nullable();
            $table->string('property_registration_number')->nullable();
            $table->text('description')->nullable();
            $table->text('observations')->nullable();

            $table->unsignedInteger('total_footage')->nullable();
            $table->unsignedInteger('utility_footage')->nullable();
            $table->unsignedInteger('land_area')->nullable();
            $table->unsignedInteger('construction_area')->nullable();

            $table->unsignedSmallInteger('bedrooms')->nullable();
            $table->unsignedSmallInteger('bathrooms')->nullable();
            $table->unsignedSmallInteger('parking_spaces')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();

            $table->decimal('appraisal_value', 15, 2)->nullable();
            $table->decimal('minimum_bid', 15, 2)->nullable();

            $table->dateTime('start_auction_date')->nullable();
            $table->dateTime('end_auction_date')->nullable();
            $table->boolean('visitation')->default(false);

            $table->foreignId('address_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();

            $table->string('source_url')->nullable();
            $table->string('source_website')->nullable();

            $table->timestamps();

            $table->index('property_type');
            $table->index('auction_type');
            $table->index('occupation_status');
            $table->index(['start_auction_date', 'end_auction_date']);
            $table->index('process');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
