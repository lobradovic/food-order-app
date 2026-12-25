<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jela iz stalne ponude kojih tog dana nema.
     */
    public function up(): void
    {
        Schema::create('dnevna_ponuda_izuzeto_jelo', function (Blueprint $table) {
            $table->foreignId('dnevna_ponuda_id')->constrained('dnevna_ponudas')->cascadeOnDelete();
            $table->foreignId('jelo_id')->constrained('jelos')->cascadeOnDelete();

            $table->primary(['dnevna_ponuda_id', 'jelo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dnevna_ponuda_izuzeto_jelo');
    }
};
