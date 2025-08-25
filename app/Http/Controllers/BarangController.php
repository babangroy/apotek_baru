<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\KonversiSatuan;
use App\Models\Satuan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;


class BarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $kategoris = Kategori::select('id', 'nama')
            ->orderBy('nama')->get();
        $satuans = Satuan::select('id', 'nama')
            ->orderBy('nama')->get();
        $tables = Barang::with(['kategori:id,nama','dasar:id,nama'])
            ->select('id', 'kode_barang', 'nama','barcode', 'kategori_id', 'satuan_dasar_id')
            ->filter(['search' => $search])
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/Barang/Index',[
            'kategorii'=>$kategoris,
            'satuan'=>$satuans,
            'table'=>$tables,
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
        $validated = $request->validate([
            'nama' => 'required|string|max:255|unique:barangs,nama',
            'barcode' => 'nullable|numeric|min:1| unique:barangs,barcode',
            'kategori_id' => 'required|exists:kategoris,id',
            'satuan_dasar_id' => 'required|exists:satuans,id',
        ], [
            'nama.required' => 'Nama barang wajib diisi.',
            'nama.max' => 'Nama barang maksimal 255 karakter.',
            'nama.unique' => 'Barang Tersebut Sudah Ada!',
            'barcode.numeric' => 'Barcode harus berupa angka!',
            'barcode.unique' => 'Barcode Tersebut Sudah Ada!',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak valid.',
            'satuan_dasar_id.required' => 'Satuan dasar wajib dipilih.',
            'satuan_dasar_id.exists' => 'Satuan dasar tidak valid.',
        ]); 

        Barang::create($validated);

        return redirect()->route('barang.index', [
            'page' => $request->input('current_page'),
            'search' => $request->input('search')])
             ->with('flash', [
                'type' => 'success',
                'message' => 'Success: Data Berhasil Disimpan!',
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Barang $barang)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Barang $barang)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Barang $barang)
    {
        $validated = $request->validate([
            'kode_barang' => 'required|string|unique:barangs,kode_barang,' . $barang->id,
            'nama' => 'required|string|max:255',
            'barcode' => 'nullable|numeric|min:1|unique:barangs,barcode,' . $barang->id . ',id',
            'kategori_id' => 'required|exists:kategoris,id',
            'satuan_dasar_id' => 'required|exists:satuans,id',
        ], [
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.unique' => 'Kode barang sudah digunakan.',
            'nama.required' => 'Nama barang wajib diisi.',
            'nama.max' => 'Nama barang maksimal 255 karakter.',
            'barcode.numeric' => 'Barcode harus berupa angka!',
            'barcode.unique' => 'Barcode Tersebut Sudah Ada!',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak valid.',
            'satuan_dasar_id.required' => 'Satuan dasar wajib dipilih.',
            'satuan_dasar_id.exists' => 'Satuan dasar tidak valid.',
        ]);

        $barang->update($validated);

        return redirect()->route('barang.index' , [
            'page' => $request->input('current_page'),
            'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Di Edit!',
            ]);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Barang $barang)
    {   
        $redirect = redirect()->route('barang.index', [
            'page' => $request->input('page'),
            'search' => $request->input('search'),
        ]);

        if ($barang->stok()->exists()){
            return $redirect->with('flash', [
                        'type' => 'error',
                        'message' => "Error: {$barang->nama} masih memiliki stok!",
                    ]);
        }

        try {
            $barang->delete();

            return $redirect->with('flash', [
                            'type' => 'success',
                            'message' => "Success: {$barang->nama} berhasil dihapus!",
                        ]);
        } catch (\Exception $e) {
            return $redirect->with('flash', [
                            'type' => 'error',
                            'message' => "Error: Gagal menghapus {$barang->nama}!",
                        ]);
        }
    }

    public function barangDenganKonversi()
    {
        $barang = Barang::whereHas('konversi')
            ->select('id', 'nama', 'kode_barang', 'satuan_dasar_id')
            ->get();

        return response()->json($barang);
    }

    public function konversiBarang($id)
    {
        $konversi = KonversiSatuan::where('barang_id', $id)
            ->with(['satuanLevel1:id,nama', 'satuanLevel2:id,nama', 'satuanLevel3:id,nama'])
            ->first();

        return response()->json([
            'satuan1' => $konversi?->satuanLevel1,
            'satuan2' => $konversi?->satuanLevel2,
            'satuan3' => $konversi?->satuanLevel3,
        ]);
    }


    
}
