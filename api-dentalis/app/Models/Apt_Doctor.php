<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Apt_Doctor extends Model
{
    
    public $timestamps = false;  // Désactive la gestion des timestamps pour ce modèle pivot

    protected $table = 'AptProfessional';

    protected $filable = [
        'idApt',
        'idProfessional',
    ];


}
