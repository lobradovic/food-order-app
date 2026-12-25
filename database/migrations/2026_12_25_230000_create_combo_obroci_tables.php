<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('combo_obroci', function (Blueprint $table) {
            $table->id();
            $table->string('naziv');
            $table->text('opis')->nullable();
            $table->decimal('cena', 10, 2);
            $table->boolean('aktivan')->default(true);
            $table->boolean('dozvoljen_specijalitet')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('combo_delovi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combo_obrok_id')->constrained('combo_obroci')->cascadeOnDelete();
            $table->foreignId('tip_jela_id')->constrained('tipovi_jela');
            $table->decimal('porcija', 3, 2)->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('combo_delovi');
        Schema::dropIfExists('combo_obroci');
    }
};
