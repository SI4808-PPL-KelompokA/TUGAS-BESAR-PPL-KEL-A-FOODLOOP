<header class="fl-topbar">
    <button type="button" class="btn btn-outline-secondary d-lg-none" id="tombolMenu" aria-label="Buka menu">Menu</button>

    <input type="search" class="form-control fl-cari" placeholder="Kolom pencarian" aria-label="Pencarian" disabled>

    <div class="ms-auto d-flex align-items-center gap-2">
        @if (Route::has('notifikasi.index'))
            <a href="{{ route('notifikasi.index') }}" class="btn btn-outline-secondary btn-sm">Notif</a>
        @else
            <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Belum tersedia">Notif</button>
        @endif

        <div class="dropdown">
            <button class="btn btn-light border fl-tombol-akun" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="fl-avatar"></span>
                {{ auth()->user()->nama }}
            </button>
            <div class="dropdown-menu dropdown-menu-end p-2" style="min-width: 240px;">
                <div class="px-2 pt-1 pb-2">
                    <div class="fw-semibold">{{ auth()->user()->nama }}</div>
                    <div class="small text-muted">{{ auth()->user()->peran?->nama_peran }}</div>
                </div>
                <div class="dropdown-divider"></div>
                @if (Route::has('profil.edit'))
                    <a class="dropdown-item" href="{{ route('profil.edit') }}">Profil saya</a>
                @else
                    <span class="dropdown-item disabled" aria-disabled="true">Profil saya</span>
                @endif
                <div class="dropdown-divider"></div>
                <button type="button" class="btn btn-utama w-100 text-start" data-bs-toggle="modal" data-bs-target="#modalKeluar">
                    Keluar (Logout)
                </button>
            </div>
        </div>
    </div>
</header>
