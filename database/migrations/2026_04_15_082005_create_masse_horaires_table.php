<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('masse_horaires', function (Blueprint $table) {
            $table->id();
            $table->string('classe')->unique();
            $table->decimal('volume_horaire', 8, 2);
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('masse_horaires');
    }
};