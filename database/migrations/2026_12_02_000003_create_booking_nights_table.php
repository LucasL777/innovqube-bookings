<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Une ligne par nuit réservée. La contrainte unique rend le
     * double-booking impossible au niveau de la base, pas seulement en PHP.
     * MySQL n'offre pas de contrainte d'exclusion, d'où cette table.
     */
    public function up(): void
    {
        Schema::create('booking_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamps();

            $table->unique(['property_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_nights');
    }
};
