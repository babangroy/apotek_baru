<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\KonversiSatuan;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\Produsen;
use App\Models\Satuan;
use App\Models\StokBarang;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PembelianController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // $faktur = session('draft_pembelian.details');
        // dd($faktur);
        
        $barang = Barang::select('id', 'nama', 'kode_barang', 'satuan_dasar_id')->get();
        $produsen = Produsen::select('id','nama')->get();
        $supplier = Supplier::select('id', 'nama')->get();
        $draftFaktur = session('draft_pembelian.faktur');
        $draftBarang = session('draft_pembelian.details');

        // Ambil semua ID yang dibutuhkan
        $barangIds = collect($draftBarang)->pluck('barang_id')->unique()->filter();
        $satuanIds = collect($draftBarang)->pluck('satuan_id')->unique()->filter();
        $produsenIds = collect($draftBarang)->pluck('produsen_id')->unique()->filter();

        // Ambil nama berdasarkan ID
        $barangMap = Barang::whereIn('id', $barangIds)->pluck('nama', 'id');
        $satuanMap = Satuan::whereIn('id', $satuanIds)->pluck('nama', 'id');
        $produsenMap = Produsen::whereIn('id', $produsenIds)->pluck('nama', 'id');

        // Tambahkan nama ke setiap item
        $draftBarang = collect($draftBarang)->map(function ($item) use ($barangMap, $satuanMap, $produsenMap) {
            return array_merge($item, [
                'barang_nama' => $barangMap[$item['barang_id']] ?? '-',
                'satuan_nama' => $satuanMap[$item['satuan_id']] ?? '-',
                'produsen_nama' => $produsenMap[$item['produsen_id']] ?? '-',
            ]);
        });

        return Inertia::render('Barang/Pembelian/Index', [
            'barang' => $barang,
            'produsen' => $produsen,
            'supplier' => $supplier,
            'draftFaktur' => $draftFaktur,
            'draftDetails' => $draftBarang,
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
    public function show(Pembelian $pembelian)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Pembelian $pembelian)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Pembelian $pembelian)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Pembelian $pembelian)
    {
        //
    }

    public function getKonversiByBarang($id)
    {
        $konversi = KonversiSatuan::where('barang_id', $id)
            ->with([
                'satuanLevel1:id,nama',
                'satuanLevel2:id,nama',
                'satuanLevel3:id,nama',
            ])
            ->get();

        return response()->json([
            'satuan1' => $konversi?->satuanLevel1,
            'satuan2' => $konversi?->satuanLevel2,
            'satuan3' => $konversi?->satuanLevel3,
        ]);
    } 

    public function storeFaktur(Request $request)
    {   
        $validated = $request->validate([
            'nomor_faktur' => 'required|string|unique:pembelians,nomor_faktur',
            'supplier_id' => 'required|exists:suppliers,id',
            'tanggal_faktur' => 'required|date',
            'tanggal_jatuh_tempo' => 'nullable|date|after_or_equal:tanggal_faktur',
            'diskon_persen' => 'nullable|numeric|min:0|max:100',
            'diskon_nominal' => 'nullable|numeric|min:0',
            'persen_ppn' => 'nullable|numeric|min:0|max:100',
            'keterangan' => 'nullable|string',
        ],[
            'nomor_faktur.required' => 'Nomor Faktur Harus Di Isi!',
            'nomor_faktur.unique' => 'Nomor Faktur Sudah Digunakan!',
            'supplier_id.required' => 'Supplier Harus Di Pilih!',
            'tanggal_faktur.required' => 'Tanggal Faktur Harus Harus Di Isi!',
            'tanggal_faktur.date' => 'Tanggal Faktur Harus Berupa Tanggal!',
            'diskon_persen.min' => 'Diskon Tidak Boleh Minus!',
            'diskon_persen.max' => 'Diskon Tidak Boleh Lebih Dari 100%!',
            'diskon_persen.numeric' => 'Diskon Harus Berupa Angka!',
            'persen_ppn.min' => 'PPN Tidak Boleh Minus!',
            'persen_ppn.max' => 'PPN Tidak Boleh Lebih Dari 100%!',
            'persen_ppn.numeric' => 'PPN Harus Berupa Angka!',
        ]);

        session()->put('draft_pembelian.faktur', $validated);

        return redirect()->back()->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Faktur Berhasil Digunakan!',
            ]);
    }

    public function storeDetail(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'satuan_id' => 'required|exists:satuans,id',
            'jumlah' => 'required|numeric|min:1',
            'harga_satuan' => 'required|numeric|min:1',
            'produsen_id' => 'required|exists:produsens,id',
            'no_batch' => 'required|string',
            'expired' => 'required|date',
        ],[
            'barang_id.required' => 'Barang Harus Di Pilih!',
            'satuan_id.required' => 'Satuan Harus Di Pilih!',
            'jumlah.required' => 'Jumlah Harus Di Di Isi!',
            'jumlah.numeric' => 'Jumlah Harus Berupa Angka!',
            'jumlah.min' => 'Jumlah Tidak Boleh Dibawah 1!',
            'harga_satuan.required' => 'Harga Harus Di Isi!',
            'harga_satuan.numeric' => 'Harga Harus Berupa Angka!',
            'harga_satuan.min' => 'Harga Harus Diatas 0!',
            'produsen_id.required' => 'Produsen Harus Di Pilih!',
            'no_batch.required' => 'No Batch Harus Di Isi!',
            'expired.required' => 'Expired Harus Di Isi!',
            'expired.date' => 'Expired Harus Brupa Tanggal dd/mm/yyyy!',
        ]);

        // Ambil data barang & konversi satuan
        $barang = Barang::with('konversi')->findOrFail($validated['barang_id']);
        $konversi = $barang->konversi;

        // Konversi ke satuan dasar
        $jumlahDasar = match (true) {
            $validated['satuan_id'] == $konversi->satuan_1_id => $validated['jumlah'],
            $validated['satuan_id'] == $konversi->satuan_2_id => $validated['jumlah'] * $konversi->jumlah_2,
            $validated['satuan_id'] == $konversi->satuan_3_id => $validated['jumlah'] * $konversi->jumlah_2 * $konversi->jumlah_3,
            default => throw ValidationException::withMessages(['satuan_id' => 'Satuan tidak valid untuk barang ini.']),
        };

        $hargaTotal = $validated['harga_satuan'] * $validated['jumlah'];

        // Ambil data PPN dan diskon dari session faktur
        $faktur = session('draft_pembelian.faktur', []);
        $ppnPersen = $faktur['persen_ppn'] ?? 0;
        $diskonPersen = $faktur['diskon_persen'] ?? 0;

        $diskonNominal = ($hargaTotal * $diskonPersen) / 100;

        $subtotal = $hargaTotal - $diskonNominal;

        $ppnNominal = ($subtotal * $ppnPersen) / 100;

        $total = $subtotal + $ppnNominal;

        $hargaPerDasar = $jumlahDasar > 0 ? $hargaTotal / $jumlahDasar : 0;

        $granddasar = $total / $jumlahDasar;

        // Simpan ke session draft
        $detail = [
            ...$validated,
            'jumlah_dasar' => $jumlahDasar,
            'total' => $hargaTotal,
            'harga_per_dasar' => $hargaPerDasar,
            'ppn_nominal' => $ppnNominal,
            'diskon_nominal' => $diskonNominal,
            'subtotal' => $subtotal,
            'grandtotalsemua' => $total,
            'grandtotaldasar' => $granddasar,
        ];

        $details = session()->get('draft_pembelian.details', []);
        $details[] = $detail;
        session()->put('draft_pembelian.details', $details);

        return redirect()->back()->with('flash', [
            'type' => 'success',
            'message' => 'Success: Detail barang berhasil ditambahkan ke draft faktur!',
        ]);
    }

    public function deleteDetail($index)
    {
        $draft = session('draft_pembelian', []);
        if (isset($draft['details'][$index])) {
            unset($draft['details'][$index]);
            $draft['details'] = array_values($draft['details']);
            session(['draft_pembelian' => $draft]);
        }

        return redirect()->back()->with('flash', [
            'type' => 'success',
            'message' => 'Success: Detail Berhasil Di Hapus',
        ]);
    }

    
    public function finalSimpan()
    {
        $draft = session('draft_pembelian');

        if (!$draft || !isset($draft['faktur'], $draft['details'])) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => 'Error: Data Draft Tidak Ditemukan!',
            ]);
        }

        try {
            DB::transaction(function () use ($draft) {

                // 1. Simpan data faktur ke tabel `pembelians`
                $pembelian = Pembelian::create([
                    'nomor_faktur'        => $draft['faktur']['nomor_faktur'],
                    'supplier_id'         => $draft['faktur']['supplier_id'],
                    'tanggal_faktur'      => $draft['faktur']['tanggal_faktur'],
                    'tanggal_jatuh_tempo' => $draft['faktur']['tanggal_jatuh_tempo'],
                    'nominal'             => collect($draft['details'])->sum('total'),
                    'diskon_persen'       => $draft['faktur']['diskon_persen'],
                    'diskon_nominal'      => collect($draft['details'])->sum('diskon_nominal'),
                    'total_subtotal'      => collect($draft['details'])->sum('subtotal'),
                    'persen_ppn'          => $draft['faktur']['persen_ppn'],
                    'total_ppn'           => collect($draft['details'])->sum('ppn_nominal'),
                    'total_akhir'         => collect($draft['details'])->sum('grandtotalsemua'),
                ]);

                // 2. Loop semua detail pembelian
                foreach ($draft['details'] as $detail) {
                    // 2.1 Simpan ke batch baru
                    $batch = BatchBarang::create([
                        'barang_id'   => $detail['barang_id'],
                        'no_batch'    => $detail['no_batch'],
                        'expired'     => $detail['expired'],
                        'produsen_id' => $detail['produsen_id'],
                        'stok'        => $detail['jumlah_dasar'],
                        'harga_beli'  => $detail['grandtotaldasar'],
                        'sumber'      => 'PEMBELIAN',
                    ]);

                    // 2.2 Simpan ke detail pembelian
                    PembelianDetail::create([
                        'pembelian_id'      => $pembelian->id,
                        'barang_id'         => $detail['barang_id'],
                        'batch_id'          => $batch->id,
                        'satuan_id'         => $detail['satuan_id'],
                        'jumlah'            => $detail['jumlah'],
                        'jumlah_dasar'      => $detail['jumlah_dasar'],
                        'harga_satuan'      => $detail['harga_satuan'],
                        'harga_per_dasar'   => $detail['harga_per_dasar'],
                        'ppn_nominal'       => $detail['ppn_nominal'],
                        'diskon_nominal'    => $detail['diskon_nominal'],
                        'subtotal'          => $detail['subtotal'],
                        'total'             => $detail['grandtotalsemua'],
                        'harga_total_dasar' => $detail['grandtotaldasar'],
                        'no_batch'          => $detail['no_batch'],
                        'expired'           => $detail['expired'],
                    ]);

                    // 2.3 Update atau insert stok
                    $stok = StokBarang::where('barang_id', $detail['barang_id'])->lockForUpdate()->first();
                    if ($stok) {
                        $stok->stok += $detail['jumlah_dasar'];
                        $stok->save();
                    } else {
                        StokBarang::create([
                            'barang_id' => $detail['barang_id'],
                            'stok' => $detail['jumlah_dasar'],
                        ]);
                    }
                }

                // 3. Hapus session draft
                Session::forget('draft_pembelian');
            });

            return redirect()->route('pembelian.index')->with('flash', [
                'type' => 'success',
                'message' => 'Success: Data Berhasil Disimpan!',
            ]);
        } catch (\Throwable $e) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => 'Error: Data Gagal Disimpan! ' . $e->getMessage(),
            ]);
        }
    }

    public function reset()
    {
        session()->forget('draft_pembelian');
                return redirect()->back()->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Direset!',
            ]);
    }
}
