@extends('layouts.main')

@section('title', 'Login Staf')

@section('container')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <section class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-lg-5">
                    <span class="badge rounded-pill bg-primary-subtle text-primary mb-3">AKSES STAF</span>
                    <h1 class="h3 fw-semibold mb-2">Login staf</h1>
                    <p class="text-body-secondary mb-4">
                        Masuk dengan akun petugas, dokter, atau farmasi yang sudah terdaftar.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('login') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                id="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Kata sandi</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                id="password" name="password" autocomplete="current-password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Masuk</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
