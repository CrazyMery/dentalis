<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAppointmentsTable extends Migration
{
    public function up()
    {
        Schema::create('Appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clientId')->nullable()->constrained('Users')->onDelete('set null');
            $table->dateTime('date');
            $table->integer('duration')->comment('Durée en minutes');
            $table->string('description')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('Appointments');
    }
}
