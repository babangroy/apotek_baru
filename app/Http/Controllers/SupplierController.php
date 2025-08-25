<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $suppliers = Supplier::select('id', 'nama', 'alamat', 'no_hp')
            ->filter(['search' => $search])
            ->orderBy('nama')
            ->paginate(15);
        return Inertia::render('Master/Supplier/Index',[
            'supplier' => $suppliers,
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
                'nama' => 'required|string|max:255|unique:suppliers,nama',
                'alamat' => 'required|string|max:255',
                'no_hp' => 'required|numeric',
            ], [
                'nama.required' => 'Nama Supplier wajib diisi.',
                'nama.max' => 'Nama Supplier maksimal 255 karakter.',
                'nama.unique' => 'Nama Supplier sudah ada',
                'alamat.required' => 'Alamat wajib diisi.',
                'alamat.max' => 'Alamat maksimal 255 karakter.',
                'no_hp.required' => 'No. Hp wajib diisi.',
                'no_hp.numeric' => 'No. Hp harus berupa angka.',
            ]);

            Supplier::create($validated);

            return redirect()->route('supplier.index',['page' => $request->input('current_page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Disimpan!',
            ]);

        } catch (QueryException $e) {
            return redirect()->back()
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Error: Data sudah ada',
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Supplier $supplier)
    {
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255|unique:suppliers,nama,' . $supplier->id,
                'alamat' => 'required|string|max:255',
                'no_hp' => 'required|numeric',
            ], [
                'nama.required' => 'Nama Supplier wajib diisi.',
                'nama.max' => 'Nama Supplier maksimal 255 karakter.',
                'nama.unique' => 'Nama Supplier sudah ada',
                'alamat.required' => 'Alamat wajib diisi.',
                'alamat.max' => 'Alamat maksimal 255 karakter.',
                'no_hp.required' => 'No. Hp wajib diisi.',
                'no_hp.numeric' => 'No. Hp harus berupa angka.',
            ]);
            
            $supplier->update($validated);

            return redirect()->route('supplier.index' , ['page' => $request->input('current_page'),'search' => $request->input('search')])
                ->with('flash', [
                    'type' => 'success',
                    'message' => 'Success: Data Berhasil Di Edit!',
            ]);

        } catch (QueryException $e) {
            return redirect()->back()
                ->with('flash', [
                    'type' => 'error',
                    'message' => 'Error: Gagal menghapus data'.$e->getMessage(),
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Supplier $supplier, Request $request)
    {
        $redirect = redirect()->route('supplier.index', [
            'page' => $request->input('page'),
            'search' => $request->input('search'),
        ]);

        // if ($supplier->stok()->exists()){
        //     return $redirect->with('flash', [
        //                 'type' => 'error',
        //                 'message' => "Error: {$supplier->nama} masih memiliki stok!",
        //             ]);
        // }

        try {
            $supplier->delete();

            return $redirect->with('flash', [
                            'type' => 'success',
                            'message' => "Success: {$supplier->nama} berhasil dihapus!",
                        ]);
        } catch (\Exception $e) {
            return $redirect->with('flash', [
                            'type' => 'error',
                            'message' => "Error: Gagal menghapus {$supplier->nama}!",
                        ]);
        }
    }
}
