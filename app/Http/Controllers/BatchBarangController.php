<?php

namespace App\Http\Controllers;

use App\Models\BatchBarang;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BatchBarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchBatch = $request->input('search_batch');
        $batchBarang = BatchBarang::with([
            'barang:id,nama,kode_barang,satuan_dasar_id',
            'barang.dasar:id,nama',
            'barang.konversi' => fn($q) => $q->orderBy('konversi')->select('id', 'barang_id', 'satuan_id', 'konversi'),
            'barang.konversi.satuan:id,nama',
            'produsen:id,nama',
        ])
        ->filter(['search' => $searchBatch])
        ->select('id', 'barang_id', 'no_batch', 'expired', 'stok', 'produsen_id')
        ->paginate(15);

        return Inertia::render('Barang/Batch/Index', [
            'batchBarang' => $batchBarang,
            'filters' => [
                'search_batch' => $searchBatch,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(BatchBarang $batchBarang)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BatchBarang $batchBarang)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BatchBarang $batchBarang)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BatchBarang $batchBarang)
    {
        //
    }
}
