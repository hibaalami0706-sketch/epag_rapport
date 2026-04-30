<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('moyennes', function (Blueprint $table) {
            $table->id();
            $table->string('matricule')->nullable();
            $table->string('nom');
            $table->string('classe');
            $table->string('annee_scolaire')->default('2024-2025');
            $table->string('mois')->default('Octobre');
            $table->float('moyenne_generale')->nullable();
            $table->float('soutenance')->nullable();
            $table->float('stage')->nullable();
            $table->integer('rang')->default(0);
            $table->string('statut')->default('Non evalue');
            $table->json('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moyennes');
    }
};