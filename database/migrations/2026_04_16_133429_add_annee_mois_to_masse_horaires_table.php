<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('masse_horaires', function (Blueprint $table) {
            $table->string('annee_scolaire')->default('2024-2025')->after('classe');
            $table->string('mois')->default('Octobre')->after('annee_scolaire');
        });
    }

    public function down(): void
    {
        Schema::table('masse_horaires', function (Blueprint $table) {
            $table->dropColumn(['annee_scolaire', 'mois']);
        });
    }
};