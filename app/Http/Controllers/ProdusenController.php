<?php

namespace App\Http\Controllers;

use App\Models\Produsen;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Inertia\Inertia;
 
class ProdusenController extends Controller
{
    /** 
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $produsens = Produsen::select('id', 'nama')
            ->filter(['search' => $search])
            ->orderBy('nama')
            ->paginate(15);
        return Inertia::render('Master/Produsen/Index',[
            'produsen' => $produsens,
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
                'nama.required' => 'Nama Produsen wajib diisi.',
                'nama.max' => 'Nama Produsen maksimal 255 karakter.',
            ]);

            Produsen::create($validated);

            return redirect()->route('produsen.index',['page' => $request->input('current_page'),'search' => $request->input('search')])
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
    public function show(Produsen $produsen)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Produsen $produsen)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Produsen $produsen)
    {
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
            ], [
                'nama.required' => 'Nama produsen wajib diisi.',
                'nama.max' => 'Nama produsen maksimal 255 karakter.',
            ]);

            $produsen->update($validated);

            return redirect()->route('produsen.index' , ['page' => $request->input('current_page'),'search' => $request->input('search')])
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
    public function destroy(Produsen $produsen ,Request $request)
    {
        $redirect = redirect()->route('produsen.index', [
            'page' => $request->input('page'),
            'search' => $request->input('search'),
        ]);

        if ($produsen->batch()->exists()){
            return $redirect->with('flash', [
                        'type' => 'error',
                        'message' => "Error: {$produsen->nama} sudah digunakan di Batch Barang",
                    ]);
        }

        try {
            $produsen->delete();

            return $redirect->with('flash', [
                            'type' => 'success',
                            'message' => "Success: {$produsen->nama} berhasil dihapus!",
                        ]);
        } catch (\Exception $e) {
            return $redirect->with('flash', [
                            'type' => 'error',
                            'message' => "Error: Gagal menghapus {$produsen->nama}!",
                        ]);
        }
    }
}
