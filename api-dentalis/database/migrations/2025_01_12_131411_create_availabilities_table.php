<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAvailabilitiesTable extends Migration
{
    public function up()
    {
        Schema::create('Availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professionalId')->constrained('Users');
            $table->datetime('startDatetime'); // Start date and time of availability
            $table->datetime('endDatetime');   // End date and time of availability
        });
    }

    public function down()
    {
        Schema::dropIfExists('Availabilities');
    }
}
