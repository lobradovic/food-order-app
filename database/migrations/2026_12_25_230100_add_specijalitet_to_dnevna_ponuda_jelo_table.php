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
        Schema::table('dnevna_ponuda_jelo', function (Blueprint $table) {
            $table->boolean('specijalitet')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dnevna_ponuda_jelo', function (Blueprint $table) {
            $table->dropColumn('specijalitet');
        });
    }
};
