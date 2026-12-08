<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();

            // Offers die with the listing they belong to, and with the buyer who made them.
            $table->unsignedBigInteger('listing_id');
            $table->unsignedBigInteger('buyer_id');

            $table->decimal('offered_price', 8, 2);
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();

            $table->foreign('listing_id')->references('id')->on('listings')->onDelete('cascade');
            $table->foreign('buyer_id')->references('id')->on('users')->onDelete('cascade');

            // Speeds up the duplicate-offer check and the "my orders" lists.
            $table->index(['listing_id', 'buyer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
