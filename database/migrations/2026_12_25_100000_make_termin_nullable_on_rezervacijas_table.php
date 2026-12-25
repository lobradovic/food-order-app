<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Porudžbine firmi nemaju termin, jer se isporuka sa njima dogovara posebno.
     */
    public function up(): void
    {
        Schema::table('rezervacijas', function (Blueprint $table) {
            $table->unsignedTinyInteger('termin')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kolona ne može da postane obavezna dok ima praznih vrednosti.
        DB::table('rezervacijas')->whereNull('termin')->update(['termin' => 12]);

        Schema::table('rezervacijas', function (Blueprint $table) {
            $table->unsignedTinyInteger('termin')->nullable(false)->change();
        });
    }
};
