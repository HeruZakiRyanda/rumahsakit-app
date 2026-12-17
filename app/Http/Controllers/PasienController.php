<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PasienController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $pasien = Pasien::latest()->paginate(10);

        return view('antrean.pasien', ['pasiens' => $pasien]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        //

        $staffs = Staff::query()
            ->where('posisi', 'Dokter')
            ->orderBy('nama')
            ->get(['id', 'nama', 'hari', 'jam']);

        return view('pendaftaran.daftar', ['staffs' => $staffs]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validate = $request->validate([
            'nama' => ['required'],
            'tgl_lahir' => ['required'],
            'jenis_kelamin' => ['required'],
            'no_hp' => ['required'],
            'alamat' => ['required'],
            'staff_id' => ['required', Rule::exists('staffs', 'id')->where('posisi', 'Dokter')],
        ]);

        Pasien::create($validate);

        return redirect()->route('pasien.create')
            ->with('success', 'Data Berhasil Dikirim');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
