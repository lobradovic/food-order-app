<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stavka je ili jedno jelo ili combo obrok, a izabrana jela iz combo obroka su u stavka_delovi.
     */
    public function up(): void
    {
        Schema::table('stavkas', function (Blueprint $table) {
            $table->unsignedBigInteger('jelo_id')->nullable()->change();
            $table->foreignId('combo_obrok_id')->nullable()->constrained('combo_obroci');
        });

        Schema::create('stavka_delovi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stavka_id')->constrained('stavkas')->cascadeOnDelete();
            $table->foreignId('jelo_id')->constrained('jelos');
            $table->decimal('porcija', 3, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stavka_delovi');

        // Kolona ne može da postane obavezna dok ima stavki bez jela.
        DB::table('stavkas')->whereNull('jelo_id')->delete();

        Schema::table('stavkas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('combo_obrok_id');
            $table->unsignedBigInteger('jelo_id')->nullable(false)->change();
        });
    }
};
