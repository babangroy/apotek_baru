<?php

namespace App\Http\Controllers;

use App\Models\BatchBarang;
use App\Models\StokBarang;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StokBarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
public function index(Request $request)
{
    $searchBarang = $request->input('search_barang');
    $searchBatch = $request->input('search_batch');

    // Tab 1: Total Stok per Barang
    $stokBarang = StokBarang::with([
        'barang:id,nama,kode_barang,satuan_dasar_id',
        'barang.dasar:id,nama',
        'barang.konversi' => fn($q) => $q->select(
            'id',
            'barang_id',
            'jumlah_2',
            'jumlah_3',
            'satuan_2_id',
            'satuan_3_id'
        ),
        'barang.konversi.satuanLevel2:id,nama',
        'barang.konversi.satuanLevel3:id,nama',
    ])
    ->filter(['search' => $searchBarang])
    ->select('id', 'barang_id', 'stok')
    ->paginate(20, ['*'], 'page_barang')
    ->through(function ($item) {
        $jumlah2 = null;
        $jumlah3 = null;

        if ($item->barang?->konversi?->jumlah_2) {
            $jumlah2 = $item->stok / $item->barang->konversi->jumlah_2;
        }

        if ($item->barang?->konversi?->jumlah_2 && $item->barang?->konversi?->jumlah_3) {
            $jumlah3 = $item->stok / $item->barang->konversi->jumlah_2 / $item->barang->konversi->jumlah_3;
        }

        return [
            'id' => $item->id,
            'stok' => $item->stok,
            'nama_barang' => $item->barang?->nama,
            'kode_barang' => $item->barang?->kode_barang,
            'satuan_1' => $item->barang?->dasar?->nama,
            'jumlah_1' => $item->stok,
            'jumlah_2' => $jumlah2,
            'jumlah_3' => $jumlah3,
            'satuan_2' => $item->barang?->konversi?->satuanLevel2?->nama,
            'satuan_3' => $item->barang?->konversi?->satuanLevel3?->nama,
        ];
    });

    // Tab 2: Stok per Batch
    $batchBarang = BatchBarang::with([
        'barang:id,nama,kode_barang,satuan_dasar_id',
        'barang.dasar:id,nama',
        'barang.konversi' => fn($q) => $q->select(
            'id',
            'barang_id',
            'jumlah_2',
            'jumlah_3',
            'satuan_2_id',
            'satuan_3_id'
        ),
        'barang.konversi.satuanLevel2:id,nama',
        'barang.konversi.satuanLevel3:id,nama',
        'produsen:id,nama',
    ])
    ->filter(['search' => $searchBatch])
    ->select('id', 'barang_id', 'no_batch', 'expired', 'stok', 'produsen_id')
    ->orderby('expired')
    ->paginate(20, ['*'], 'page_batch')
    ->through(function ($item) {
        $jumlah2 = null;
        $jumlah3 = null;

        if ($item->barang?->konversi?->jumlah_2) {
            $jumlah2 = $item->stok / $item->barang->konversi->jumlah_2;
        }

        if ($item->barang?->konversi?->jumlah_2 && $item->barang?->konversi?->jumlah_3) {
            $jumlah3 = $item->stok / $item->barang->konversi->jumlah_2 / $item->barang->konversi->jumlah_3;
        }

        return [
            'id' => $item->id,
            'stok' => $item->stok,
            'no_batch' => $item->no_batch,
            'expired' => $item->expired,
            'nama_barang' => $item->barang?->nama,
            'kode_barang' => $item->barang?->kode_barang,
            'satuan_1' => $item->barang?->dasar?->nama,
            'jumlah_1' => $item->stok,
            'jumlah_2' => $jumlah2,
            'jumlah_3' => $jumlah3,
            'satuan_2' => $item->barang?->konversi?->satuanLevel2?->nama,
            'satuan_3' => $item->barang?->konversi?->satuanLevel3?->nama,
            'produsen' => $item->produsen?->nama,
        ];
    });
    return Inertia::render('Barang/StokBarang/Index', [
        'stokBarang' => $stokBarang,
        'batchBarang' => $batchBarang,
        'filters' => [
            'search_barang' => $searchBarang,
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
    public function show(StokBarang $stokBarang)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(StokBarang $stokBarang)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, StokBarang $stokBarang)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StokBarang $stokBarang)
    {
        //
    }
}
