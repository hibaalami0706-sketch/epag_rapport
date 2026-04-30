<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasseHoraire extends Model
{
    protected $fillable = ['classe', 'annee_scolaire', 'mois', 'volume_horaire'];
}