<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('novels', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g., RSV-01
            $table->string('slug')->unique(); // e.g., juche-archipelago
            $table->string('status')->default('DRAFT'); // DRAFT | IN_PROGRESS | COMPLETED
            $table->unsignedTinyInteger('clearance_level')->default(1);
            $table->jsonb('meta')->nullable(); // coordinates, timeline_year, ambient_audio, genre_tags
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('novels');
    }
};
