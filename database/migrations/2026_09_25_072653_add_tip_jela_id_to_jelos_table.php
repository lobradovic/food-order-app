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
        Schema::table('jelos', function (Blueprint $table) {
            $table->foreignId('tip_jela_id')
                ->nullable()
                ->constrained('tipovi_jela')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jelos', function (Blueprint $table) {
            $table->dropForeign(['tip_jela_id']);
            $table->dropColumn('tip_jela_id');
        });
    }
};
