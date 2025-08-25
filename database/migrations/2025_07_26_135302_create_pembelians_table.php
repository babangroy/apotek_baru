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
        Schema::create('pembelians', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_faktur')->unique();
            $table->foreignId('supplier_id')->constrained()->onDelete('restrict');
            $table->date('tanggal_faktur');
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('diskon_persen', 5, 2)->default(0); // <- user bisa isi %
            $table->decimal('diskon_nominal', 15, 2)->default(0); // <- atau isi langsung nominal
            $table->decimal('total_subtotal', 15, 2)->default(0); // sebelum PPN
            $table->decimal('total_ppn', 15, 2)->default(0);      // total semua PPN dari detail
            $table->decimal('total_akhir', 15, 2)->default(0);    // subtotal + PPN
            $table->timestamps();
            $table->softDeletes();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembelians');
    }
};
