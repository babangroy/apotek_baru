<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request; 
use Inertia\Inertia;

class KategoriController extends Controller
{ 
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $kategoris = Kategori::select('id', 'nama')
            ->filter(['search' => $search])
            ->orderBy('nama')
            ->paginate(15);
        return Inertia::render('Master/Kategori/Index',[
            'kategori' => $kategoris,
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

            Kategori::create($validated);

            return redirect()->route('kategori.index',['page' => $request->input('current_page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Disimpan!',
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
     * Display the specified resource.
     */
    public function show(Kategori $kategori)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Kategori $kategori)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kategori $kategori)
    {
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
            ], [
                'nama.required' => 'Nama satuan wajib diisi.',
                'nama.max' => 'Nama satuan maksimal 255 karakter.',
            ]);

            $kategori->update($validated);

            return redirect()->route('kategori.index' , [
                'page' => $request->input('current_page'),
                'search' => $request->input('search')])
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
    public function destroy(Kategori $kategori ,Request $request)
    {
        if ($kategori->barangs()->exists()) {
            return redirect()
                ->route('kategori.index', ['page' => $request->input('page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'error',
                    'message' => "Error: Kategori '{$kategori->nama}' masih digunakan oleh barang lain.",
                ]);
        }

        try {
            $kategori->delete();

            return redirect()
                ->route('kategori.index', ['page' => $request->input('page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => "Success: {$kategori->nama} berhasil dihapus!",
                ]);
        } catch (\Exception $e) {
            return redirect()
                ->route('kategori.index', ['page' => $request->input('page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'error',
                    'message' => "Error: Gagal menghapus {$kategori->nama}!",
                ]);
        }
    }
}
