<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarot_spread_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarot_spread_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('label');
            $table->unsignedTinyInteger('position_index');
            $table->unique(['tarot_spread_id', 'position_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarot_spread_positions');
    }
};
