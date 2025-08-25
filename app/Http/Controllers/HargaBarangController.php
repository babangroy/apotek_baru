<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\HargaBarang;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HargaBarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $batchBarangs = BatchBarang::with([
            'barang:id,kode_barang,nama',
            'barang.konversi:id,barang_id,satuan_1_id,satuan_2_id,jumlah_2,satuan_3_id,jumlah_3',
            'barang.konversi.satuanLevel1:id,nama',
            'barang.konversi.satuanLevel2:id,nama',
            'barang.konversi.satuanLevel3:id,nama',
            'barang.hargaBarangs:id,barang_id,batch_id,satuan_id,harga,level_harga',
        ])
        ->select('batch_barangs.id', 'batch_barangs.barang_id', 'batch_barangs.no_batch', 'batch_barangs.harga_beli')
        ->join('barangs', 'batch_barangs.barang_id', '=', 'barangs.id')
        ->filter(['search' => $search])
        ->orderBy('barangs.nama', 'asc')
        ->paginate(15);

        $data = $batchBarangs->through(function ($batch) {
            $konversi = $batch->barang->konversi;

            return [
                'id' => $batch->id,
                'barang' => [
                    'id' => $batch->barang->id,
                    'nama' => $batch->barang->nama,
                    'kode_barang' => $batch->barang->kode_barang,
                    'konversi' => [
                        'satuan_1'   => $konversi?->satuanLevel1?->nama,
                        'satuan_1_id'=> $konversi?->satuanLevel1?->id,
                        'satuan_2'   => $konversi?->satuanLevel2?->nama,
                        'satuan_2_id'=> $konversi?->satuanLevel2?->id,
                        'satuan_3'   => $konversi?->satuanLevel3?->nama,
                        'satuan_3_id'=> $konversi?->satuanLevel3?->id,
                        'jumlah_2'   => $konversi?->jumlah_2,
                        'jumlah_3'   => $konversi?->jumlah_3,
                    ],
                ],
                'no_batch'   => $batch->no_batch,
                'harga1Beli' => $batch->harga_beli,
                'harga1Jual' => $batch->barang->hargaBarangs
                    ->where('batch_id', $batch->id)->firstWhere('level_harga', 1)?->harga,
                'harga2Jual' => $batch->barang->hargaBarangs
                    ->where('batch_id', $batch->id)->firstWhere('level_harga', 2)?->harga,
                'harga3Jual' => $batch->barang->hargaBarangs
                    ->where('batch_id', $batch->id)->firstWhere('level_harga', 3)?->harga,
            ];
        });

        return Inertia::render('Barang/Harga/Index', [
            'batch' => $data,
            'filters' => [
                'search' => $search,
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
        $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'batch_id' => 'nullable|exists:batch_barangs,id',
            'harga1' => 'nullable|numeric',
            'harga2' => 'nullable|numeric',
            'harga3' => 'nullable|numeric',
        ]);

        $barang = Barang::with('konversi')->findOrFail($request->barang_id);
        $konversi = $barang->konversi;

        $hargaData = [
            1 => ['harga' => $request->harga1, 'satuan_id' => $konversi?->satuan_1_id],
            2 => ['harga' => $request->harga2, 'satuan_id' => $konversi?->satuan_2_id],
            3 => ['harga' => $request->harga3, 'satuan_id' => $konversi?->satuan_3_id],
        ];

        foreach ($hargaData as $level => $data) {
            if ($data['satuan_id'] && $data['harga'] !== null) {
                HargaBarang::updateOrCreate([
                    'barang_id' => $barang->id,
                    'batch_id' => $request->batch_id,
                    'level_harga' => $level,
                ], [
                    'satuan_id' => $data['satuan_id'],
                    'harga' => $data['harga'],
                ]);
            }
        }

        return redirect()->route('harga.index',['page' => $request->input('current_page'),'search' => $request->input('search')])
            ->with('flash', [
                'type' => 'success',
                'message' => 'Success: Harga Berhasil Disimpan!',
        ]);
    }



    /**
     * Display the specified resource.
     */
    public function show(HargaBarang $hargaBarang)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(HargaBarang $hargaBarang)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, HargaBarang $hargaBarang)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(HargaBarang $hargaBarang)
    {
        //
    }
}
