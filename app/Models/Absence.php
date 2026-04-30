<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absence extends Model
{
    protected $fillable = ['nom', 'classe', 'annee_scolaire', 'mois', 'seances', 'heures', 'pourcentage'];
}