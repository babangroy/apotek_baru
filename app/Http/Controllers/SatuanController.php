<?php

namespace App\Http\Controllers;

use App\Models\Satuan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SatuanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search'); 
        $satuans = Satuan::select('id', 'nama')
            ->filter(['search' => $search])
            ->orderBy('nama')
            ->paginate(15);
        return Inertia::render('Master/Satuan/Index',[
            'satuan' => $satuans,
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
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
            ], [
                'nama.required' => 'Nama satuan wajib diisi.',
                'nama.max' => 'Nama satuan maksimal 255 karakter.',
            ]);

            Satuan::create($validated);

            return redirect()->route('satuan.index',['page' => $request->input('current_page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Disimpan!',
            ]);

        } catch (QueryException $e) {
            return redirect()->back()
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Error: Data Sudah Ada!',
            ]);
        }

    }

    /**
     * Display the specified resource.
     */
    public function show(Satuan $satuan)
    {
        //
    }

    /**
     * Show the form for editing the specified resource. 
     */
    public function edit(Satuan $satuan)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Satuan $satuan)
    {
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
            ], [
                'nama.required' => 'Nama satuan wajib diisi.',
                'nama.max' => 'Nama satuan maksimal 255 karakter.', 
            ]);

            $satuan->update($validated);

            return redirect()->route('satuan.index' , ['page' => $request->input('current_page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Di Edit!',
            ]);

        } catch (QueryException) {
            return redirect()->back()
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Error: Data Sudah Ada!',
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Satuan $satuan ,Request $request)
    {
        if ($satuan->barangs()->exists()) {
            return redirect()
                ->route('satuan.index', ['page' => $request->input('page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'error',
                    'message' => "Error: satuan '{$satuan->nama}' masih digunakan oleh barang lain.",
                ]);
        }

        try {
            $satuan->delete();

            return redirect()
                ->route('satuan.index', ['page' => $request->input('page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => "Success: {$satuan->nama} berhasil dihapus!",
                ]);
        } catch (\Exception $e) {
            return redirect()
                ->route('satuan.index', ['page' => $request->input('page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'error',
                    'message' => "Error: Gagal menghapus {$satuan->nama}!",
                ]);
        }
    }
}
