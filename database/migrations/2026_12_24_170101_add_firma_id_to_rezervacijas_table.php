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
        Schema::table('rezervacijas', function (Blueprint $table) {
            $table->foreignId('firma_id')
                ->nullable()
                ->constrained('firme')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rezervacijas', function (Blueprint $table) {
            $table->dropForeign(['firma_id']);
            $table->dropColumn('firma_id');
        });
    }
};
