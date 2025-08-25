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
        Schema::create('harga_margins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('harga_barang_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained();
            $table->decimal('margin', 15, 2);
            $table->timestamps();
            $table->unique(['harga_barang_id', 'customer_id']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('harga_margins');
    }
};
