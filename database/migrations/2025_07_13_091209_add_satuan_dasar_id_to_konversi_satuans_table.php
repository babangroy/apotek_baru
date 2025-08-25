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
        Schema::table('konversi_satuans', function (Blueprint $table) {
            $table->foreignId('satuan_dasar_id')
                ->nullable() // sementara nullable agar tidak error
                ->after('satuan_id')
                ->constrained('satuans')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('konversi_satuans', function (Blueprint $table) {
            //
        });
    }
};
