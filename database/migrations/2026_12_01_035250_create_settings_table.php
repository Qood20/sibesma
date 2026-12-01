<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('automatic_enabled')->default(false);
            $table->unsignedTinyInteger('volume')->default(70);
            $table->unsignedSmallInteger('duration')->default(5);
            $table->string('timezone')->default('Asia/Jakarta');
            $table->string('selected_sound')->nullable();
            $table->timestamps();
        });

        DB::table('settings')->insert([
            'id' => 1,
            'automatic_enabled' => false,
            'volume' => 70,
            'duration' => 5,
            'timezone' => 'Asia/Jakarta',
            'selected_sound' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
