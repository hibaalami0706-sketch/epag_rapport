<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Moyenne extends Model
{
    protected $fillable = [
        'matricule', 'nom', 'classe', 'annee_scolaire', 'mois',
        'moyenne_generale', 'soutenance', 'stage', 'rang', 'statut', 'notes'
    ];

    protected $casts = [
        'notes' => 'array',
    ];
}