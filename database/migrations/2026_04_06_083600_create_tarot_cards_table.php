<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarot_cards', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('arcana');
            $table->unsignedTinyInteger('number');
            $table->string('image_path');
            $table->text('meaning_upright');
            $table->text('meaning_reversed');
            $table->json('keywords_upright');
            $table->json('keywords_reversed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarot_cards');
    }
};
