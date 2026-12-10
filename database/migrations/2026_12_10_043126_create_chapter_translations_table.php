<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapter_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10)->index(); // en, ro, ko, ja, zh, etc.
            $table->string('title');
            $table->string('slug');
            $table->longText('content_html');
            $table->boolean('is_auto_translated')->default(false);
            $table->timestamps();

            $table->unique(['chapter_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_translations');
    }
};
