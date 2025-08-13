<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('aptProfessional', function (Blueprint $table) {
            $table->foreignId('idApt')->constrained('Appointments')->onDelete('cascade');
            $table->foreignId('idProfessional')->constrained('Users')->onDelete('cascade');
            $table->primary(['idApt', 'idProfessional']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('AptProfessional');
    }
};
