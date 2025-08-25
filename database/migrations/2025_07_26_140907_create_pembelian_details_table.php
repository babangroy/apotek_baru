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
        Schema::create('pembelian_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelian_id')->constrained()->onDelete('cascade');
            $table->foreignId('barang_id')->constrained()->onDelete('restrict');
            $table->foreignId('satuan_id')->constrained('satuans')->onDelete('restrict');
            $table->decimal('jumlah', 15, 2);        
            $table->decimal('harga_satuan', 15, 2);  
            $table->decimal('jumlah_dasar', 15, 2); 
            $table->decimal('harga_per_dasar', 15, 2); 
            $table->decimal('ppn_persen', 5, 2)->default(0);     
            $table->decimal('ppn_nominal', 15, 2)->default(0); 
            $table->decimal('subtotal', 15, 2)->default(0);    
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('harga_total_dasar', 15, 2);
            $table->string('no_batch')->nullable();
            $table->date('expired')->nullable();
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembelian_details');
    }
};
