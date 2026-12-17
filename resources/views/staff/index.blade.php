@extends('layouts.main')
@section('title', 'Data Dokter')

@section('container')
    <h1 class="mb-2">Jadwal Dokter</h1>
    <span class="mb-3">Daftar Dokter</span>
    <div class="border rounded-3 overflow-auto m-1">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">No Telepon</th>
                    <th scope="col">Jadwal</th>
                    <th scope="col">Posisi</th>

                </tr>
            </thead>
            <tbody>

                @foreach ($staff as $row)
                    <tr>
                        <td>{{ $staff->firstItem() + $loop->index }}</td>
                        <td>{{ $row->nama }}</td>
                        <td>{{ $row->email }}</td>
                        <td>{{ $row->no_hp }}</td>
                        <td>{{ $row->hari }}, {{ $row->jam }}</td>
                        <td>{{ $row->posisi }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $staff->links() }}
@endsection
