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
        Schema::create('batch_barangs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barang_id')->constrained()->onDelete('cascade');
            $table->string('no_batch')->nullable();
            $table->date('expired')->nullable();
            $table->foreignId('produsen_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('stok', 12, 2); // stok per batch
            $table->string('sumber')->nullable(); // contoh: stok_awal, pembelian
            $table->date('tanggal_masuk')->nullable();
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_barangs');
    }
};
