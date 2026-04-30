<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pfe extends Model
{
    protected $table = 'pfes';

    protected $fillable = [
        'nom', 'classe', 'type', 'annee_scolaire', 'periode',
        'sujet', 'encadrant', 'etapes_faites', 'total_etapes',
        'avancement', 'etapes'
    ];

    protected $casts = [
        'etapes' => 'array',
        'avancement' => 'float',
    ];
}