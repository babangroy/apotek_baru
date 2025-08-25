<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KonversiSatuan;
use App\Models\Satuan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class KonversiSatuanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $barangs = Barang::with('dasar:id,nama')
            ->select('id', 'nama','satuan_dasar_id')
            ->orderBy('nama')->get();
        $satuans = Satuan::select('id', 'nama')
            ->orderBy('nama')->get(); 
        $konversis = KonversiSatuan::with([
            'barang:id,kode_barang,nama',
            'satuanLevel1:id,nama',
            'satuanLevel2:id,nama',
            'satuanLevel3:id,nama',
        ])
            ->select('konversi_satuans.*') // <- ambil ID asli
            ->join('barangs', 'konversi_satuans.barang_id', '=', 'barangs.id')
            ->filter(['search' => $search])
            ->orderBy('barangs.nama')
            ->paginate(15);
        
        $konversis->getCollection()->transform(function ($item) {
            return [
                'id' => $item->id,
                'barang_id' => $item->barang->id ?? null,
                'kode_barang' => $item->barang->kode_barang ?? '-',
                'nama_barang' => $item->barang->nama ?? '-',

                'satuan_1_id' => $item->satuanLevel1->id ?? null,
                'satuan_1_nama' => $item->satuanLevel1->nama ?? '-',

                'satuan_2_id' => $item->satuanLevel2->id ?? null,
                'satuan_2_nama' => $item->satuanLevel2->nama ?? '-',
                'jumlah_2' => $item->jumlah_2,

                'satuan_3_id' => $item->satuanLevel3->id ?? null,
                'satuan_3_nama' => $item->satuanLevel3->nama ?? '-',
                'jumlah_3' => $item->jumlah_3,
            ];
        });

        return Inertia::render('Master/Konversi_Satuan/Index',[
            'page' => $request->input('current_page'),
            'konversi' => $konversis,
            'filters' => [
                'search' => $search,
                ],
            'barang' => $barangs,
            'satuan' => $satuans,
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
        $request->merge([
            'jumlah_2' => $request->input('jumlah_2') === '' ? null : $request->input('jumlah_2'),
            'jumlah_3' => $request->input('jumlah_3') === '' ? null : $request->input('jumlah_3'),]);

        $validated = $request->validate([
            'barang_id'    => 'required|exists:barangs,id',
            'satuan_1_id'  => 'required|exists:satuans,id',
            'satuan_2_id'  => 'nullable|exists:satuans,id',
            'satuan_3_id'  => 'nullable|exists:satuans,id',
            'jumlah_2'     => 'nullable|numeric|min:1',
            'jumlah_3'     => 'nullable|numeric|min:1',
        ], [
            'barang_id.required'   => 'Nama Barang Wajib Di Pilih',
            'satuan_1_id.required' => 'Satuan level 1 Wajib Di Pilih!',
            'jumlah_2.numeric'     => 'Jumlah 2 harus berupa angka!',
            'jumlah_3.numeric'     => 'Jumlah 3 harus berupa angka!',
            'jumlah_2.min'         => 'Jumlah minimal 1!',
            'jumlah_3.min'         => 'Jumlah minimal 1!',
        ]);

        $manualErrors = $this->validateManualKonversi($validated);

        if (!empty($manualErrors)) {
            return redirect()->back()->withErrors($manualErrors)->withInput();
        }

        $exists = KonversiSatuan::where('barang_id', $validated['barang_id'])
            ->exists();

        if ($exists) {
            return redirect()->back()->with('flash', [
                'type' => 'error',
                'message' => 'Error: Konversi dengan barang tersebut sudah ada!',
            ]);
        }

        KonversiSatuan::create($validated);

        return redirect()->route('konversi.index', [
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
    public function show(KonversiSatuan $konversiSatuan)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(KonversiSatuan $konversiSatuan)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, KonversiSatuan $konversi)
    {

        $validated = $request->validate([
            'satuan_2_id'  => 'nullable|exists:satuans,id',
            'satuan_3_id'  => 'nullable|exists:satuans,id',
            'jumlah_2'     => 'nullable|numeric|min:1',
            'jumlah_3'     => 'nullable|numeric|min:1',
        ], [
            'jumlah_2.numeric' => 'Jumlah 2 harus berupa angka!',
            'jumlah_3.numeric' => 'Jumlah 3 harus berupa angka!',
            'jumlah_2.min'     => 'Jumlah minimal 1!',
            'jumlah_3.min'     => 'Jumlah minimal 1!',
        ]);

        $manualErrors = $this->validateManualKonversi($validated);
        if (!empty($manualErrors)) {
            return redirect()->back()->withErrors($manualErrors)->withInput();
        }

        // Update jika semua valid
        $konversi->update($validated);

        return redirect()->route('konversi.index', [
            'page' => $request->input('current_page'),
            'search' => $request->input('search'),
        ])->with('flash', [
            'type' => 'success',
            'message' => 'Success: Data Berhasil Di Edit!',
        ]);
    }



    /**
     * Remove the specified resource from storage.
     */
    public function destroy(KonversiSatuan $konversi, Request $request)
    {
        try {
            $exists = DB::table('stok_barangs')
                ->where('barang_id', $konversi->barang_id)
                ->exists();

            if ($exists) {
                return redirect()
                    ->route('konversi.index', [
                        'page' => $request->input('page'),
                        'search' => $request->input('search')
                    ])
                    ->with('flash', [
                        'type' => 'error',
                        'message' => "Error: Konversi tersebut masih digunakan di stok!",
                    ]);
            }
            
            $konversi->delete();

            return redirect()
                ->route('konversi.index', [
                    'page' => $request->input('page'),
                    'search' => $request->input('search')
                ])
                ->with('flash', [
                    'type' => 'success',
                    'message' => "Success: Data berhasil dihapus!",
                ]);

        } catch (\Exception $e) {
            return redirect()
                ->route('konversi.index', [
                    'page' => $request->input('page'),
                    'search' => $request->input('search')
                ])
                ->with('flash', [
                    'type' => 'error',
                    'message' => "Error: Gagal menghapus data!",
                ]);
        }
    }

    private function validateManualKonversi(array $data)
    {
        $errors = [];

        $s1 = $data['satuan_1_id'] ?? null;
        $s2 = $data['satuan_2_id'] ?? null;
        $s3 = $data['satuan_3_id'] ?? null;

        $j2 = $data['jumlah_2'] ?? null;
        $j3 = $data['jumlah_3'] ?? null;

        // Level 2: satuan diisi tapi jumlah kosong
        if ($s2 && $j2 === null) {
            $errors['jumlah_2'] = 'Harap isi jumlah level 2 jika satuan level 2 diisi!';
        }

        // Level 2: jumlah diisi tapi satuan kosong
        if ($j2 !== null && !$s2) {
            $errors['satuan_2_id'] = 'Harap isi satuan level 2 jika jumlah level 2 diisi!';
        }

        // Level 3: satuan diisi tapi jumlah kosong
        if ($s3 && $j3 === null) {
            $errors['jumlah_3'] = 'Harap isi jumlah level 3 jika satuan level 3 diisi!';
        }

        // Level 3: jumlah diisi tapi satuan kosong
        if ($j3 !== null && !$s3) {
            $errors['satuan_3_id'] = 'Harap isi satuan level 3 jika jumlah level 3 diisi!';
        }

        // Validasi: Tidak boleh mengisi level 3 jika level 2 kosong
        $s2Filled = !is_null($s2);
        $j2Filled = !is_null($j2);
        $s3Filled = !is_null($s3);
        $j3Filled = !is_null($j3);

        // Jika salah satu field level 3 terisi, maka level 2 harus lengkap
        if ($s3Filled || $j3Filled) {
            // Jika satuan 2 belum dipilih
            if (!$s2Filled) {
                $errors['satuan_2_id'] = 'Satuan level 2 harus diisi sebelum mengisi level 3!';
            }

            // Jika jumlah 2 belum diisi dan satuan 2 sudah dipilih
            if (!$j2Filled && $s2Filled) {
                $errors['jumlah_2'] = 'Jumlah 2 harus diisi sebelum mengisi level 3!';
            }
        }


        // Validasi: Tidak boleh ada satuan yang sama
        if ($s2 && $s2 == $s1) {
            $errors['satuan_2_id'] = 'Satuan level 2 tidak boleh sama dengan level 1!';
        }

        if ($s3) {
            if ($s3 == $s1) {
                $errors['satuan_3_id'] = 'Satuan level 3 tidak boleh sama dengan level 1!';
            } elseif ($s2 && $s3 == $s2) {
                $errors['satuan_3_id'] = 'Satuan level 3 tidak boleh sama dengan level 2!';
            }
        }

        return $errors;
    }


}
