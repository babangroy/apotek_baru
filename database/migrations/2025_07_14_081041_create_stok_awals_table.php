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
        Schema::create('stok_awals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained()->onDelete('cascade');
            $table->foreignId('satuan_id')->constrained()->onDelete('cascade');
            $table->decimal('jumlah', 12, 2);
            $table->decimal('konversi', 12, 4);
            $table->decimal('total_dasar', 14, 4); // jumlah * konversi
            $table->string('no_batch')->nullable();
            $table->date('expired')->nullable();
            $table->foreignId('produsen_id')->nullable()->constrained()->nullOnDelete();
            $table->date('tanggal')->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok_awals');
    }
};
