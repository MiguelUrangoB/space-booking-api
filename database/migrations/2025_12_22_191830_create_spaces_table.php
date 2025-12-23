<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type'); // meeting_room, auditorium, office, conference_room, etc.
            $table->integer('capacity');
            $table->string('location');
            $table->decimal('price_per_hour', 10, 2)->default(0);
            $table->json('amenities')->nullable(); // wifi, projector, whiteboard, etc.
            $table->json('images')->nullable();
            $table->boolean('is_active')->default(true);
            $table->time('available_from')->default('08:00:00');
            $table->time('available_until')->default('20:00:00');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('spaces');
    }
};
