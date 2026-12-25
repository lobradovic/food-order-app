<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('firme', function (Blueprint $table) {
            $table->id();
            $table->string('naziv');
            $table->string('pib', 9)->unique();
            $table->string('maticni_broj', 8);
            $table->string('email');
            $table->string('adresa');
            $table->string('status')->default('na_cekanju'); // na_cekanju, odobrena, blokirana
            $table->timestamps();
        });

        // Baza koja je već napunjena ne pokreće RoleSeeder ponovo.
        if (DB::table('roles')->exists()) {
            DB::table('roles')->updateOrInsert(['naziv_role' => 'Firma admin']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('firme');
    }
};
