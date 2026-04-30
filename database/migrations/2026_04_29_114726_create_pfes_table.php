<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pfes', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('classe');
            $table->string('type')->default('PFA'); // PFA ou PFE
            $table->string('annee_scolaire');
            $table->string('periode')->nullable();
            $table->text('sujet')->nullable();
            $table->string('encadrant')->nullable();
            $table->integer('etapes_faites')->default(0);
            $table->integer('total_etapes')->default(16);
            $table->decimal('avancement', 5, 2)->default(0);
            $table->json('etapes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pfes');
    }
};