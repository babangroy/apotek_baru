<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\Produsen;
use App\Models\Satuan;
use App\Models\StokAwal;
use App\Models\StokBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StokAwalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $barangs = Barang::with(['dasar:id,nama'])
            ->select('id', 'nama', 'satuan_dasar_id')
            ->orderBy('nama')->get();
        $satuans = Satuan::select('id', 'nama')
            ->orderBy('nama')->get();
        $produsens = Produsen::select('id', 'nama')
            ->orderBy('nama')->get();

        return Inertia::render('Barang/StokAwal/Index',[
            'barang'=>$barangs,
            'satuan'=>$satuans,
            'produsen'=>$produsens,
            'filters' => [
                'search' => $search,
            ],
            'drafts' => session('stok_awal_sesi', []),
        ]);
         
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        dd($request);
    }

    /**
     * Display the specified resource.
     */
    public function show(StokAwal $stokAwal)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(StokAwal $stokAwal)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, StokAwal $stokAwal)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StokAwal $stokAwal)
    {
        //
    }
    
    public function storeToSession(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'satuan_id' => 'required|exists:satuans,id',
            'jumlah' => 'required|numeric|min:0',
            'konversi' => 'required|numeric|min:0',
            'total_dasar' => 'required|numeric|min:0',
            'harga_beli' => 'required|numeric|min:0',
            'no_batch' => 'required|string|max:255',
            'expired' => 'required|date',
            'produsen_id' => 'required|exists:produsens,id',
        ],[
            'barang_id.required'=>'Nama Barang harus di pilih!',
            'satuan_id.required'=>'Satuan Beli harus di pilih!',
            'jumlah.required'=>'Jumlah harus di isi!',
            'konversi.required'=>'1 Satuan beli berapa satuan dasar yaa??',
            'total_dasar.required'=>'Total Dasar harus di isi!',
            'harga_beli.required'=>'Harga Beli harus di isi!',
            'no_batch.required'=>'Harga Beli harus di isi!',
            'expired.required'=>'Tgl Expired harus di isi!',
            'produsen_id.required'=>'Produsen harus di isi!',
        ]);
        $harga_beli_satuan = $validated['harga_beli'] / $validated['total_dasar'];
        $drafts = session()->get('stok_awal_sesi', []);
        $drafts[] = [
            'barang_id' => $validated['barang_id'],
            'satuan_id' => $validated['satuan_id'],
            'jumlah' => $validated['jumlah'],
            'konversi' => $validated['konversi'],
            'total_dasar' => $validated['total_dasar'],
            'harga_beli_satuan' => $harga_beli_satuan,
            'harga_beli' => $validated['harga_beli'],
            'no_batch' => $validated['no_batch'],
            'expired' => $validated['expired'],
            'produsen_id' => $validated['produsen_id'],
        ];
        session(['stok_awal_sesi' => $drafts]);
        

        return redirect()->back()->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Di Tambah!',
            ]);
    }

    public function storeFinal()
    {
        $drafts = session('stok_awal_sesi', []);

        DB::beginTransaction();
        try {
            foreach ($drafts as $data) {
                
                // 1. Simpan ke stok_awals
                StokAwal::create([
                    'barang_id' => $data['barang_id'],
                    'satuan_id' => $data['satuan_id'],
                    'jumlah' => $data['jumlah'],
                    'konversi' => $data['konversi'],
                    'total_dasar' => $data['total_dasar'],
                    'harga_beli' => $data['harga_beli'],
                    'no_batch' => $data['no_batch'],
                    'expired' => $data['expired'],
                    'produsen_id' => $data['produsen_id'],
                    'user_id' => Auth::id(),
                ]);

                // 2. Update stok_barang (tambah stok per barang)
                $stokBarang = StokBarang::firstOrNew(['barang_id' => $data['barang_id']]);
                $stokBarang->stok = ($stokBarang->stok ?? 0) + $data['total_dasar'];
                $stokBarang->save();

                // 3. Simpan ke batch_barang (stok per batch)
                BatchBarang::create([
                    'barang_id' => $data['barang_id'],
                    'no_batch' => $data['no_batch'],
                    'expired' => $data['expired'],
                    'produsen_id' => $data['produsen_id'],
                    'stok' => $data['total_dasar'],
                    'harga_beli' => $data['harga_beli_satuan'],
                    'sumber' => 'STOK AWAL',
                ]);
            }

            // Hapus session draft
            session()->forget('stok_awal_sesi');

            DB::commit();
            return redirect()->route('stokawal.index')->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Di Simpan!',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack(); 
            return back()->with('flash', [
                    'type' => 'error',
                    'message' => 'Error: Data gagal di simpan',
            ]);
        }
    }

    public function resetDraft()
    {
        session()->forget('stok_awal_sesi');

        return redirect()->back()->with('flash', [
            'type' => 'success',
            'message' => 'Draft berhasil direset.',
        ]);
    }




}
