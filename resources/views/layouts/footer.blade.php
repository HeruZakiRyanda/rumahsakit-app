<footer class="border-top bg-white px-3 px-lg-4 py-3">
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
        <small class="text-body-secondary">Portal administrasi rumah sakit</small>

        @guest
            <nav class="d-flex align-items-center gap-3" aria-label="Navigasi footer">
                <a href="/" class="small link-secondary text-decoration-none">Dashboard</a>
                <a href="{{ route('rumahsakit.index') }}" class="small link-secondary text-decoration-none">Data Staff</a>
            </nav>
        @endguest
    </div>
</footer>