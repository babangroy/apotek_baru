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
        Schema::create('harga_barangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('batch_barangs')->cascadeOnDelete();
            $table->foreignId('satuan_id')->constrained('satuans');
            $table->decimal('harga', 15, 2);
            $table->timestamps();

            $table->unique(['barang_id', 'batch_id', 'satuan_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('harga_barangs');
    }
};
