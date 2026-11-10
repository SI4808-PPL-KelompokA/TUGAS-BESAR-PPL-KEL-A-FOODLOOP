<header class="fl-topbar">
    <button type="button" class="btn btn-sekunder btn-sm d-lg-none" id="tombolMenu"
        aria-controls="sidebar" aria-expanded="false">Menu</button>

    <input type="search" class="form-control fl-cari" placeholder="Pencarian segera hadir" aria-label="Pencarian" disabled>

    <div class="ms-auto d-flex align-items-center gap-2">
        @if (Route::has('notifikasi.index'))
            <a href="{{ route('notifikasi.index') }}" class="btn btn-sekunder btn-sm">Notifikasi</a>
        @else
            <button type="button" class="btn btn-sekunder btn-sm" disabled>Notifikasi <small class="fl-segera">Segera</small></button>
        @endif

        <div class="dropdown">
            <button class="fl-tombol-akun" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="fl-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span>
                <span class="fl-nama">{{ auth()->user()->nama }}</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end p-2" style="min-width: 240px;">
                <div class="px-2 pt-1 pb-2">
                    <div class="fw-bold">{{ auth()->user()->nama }}</div>
                    <div class="small text-muted">{{ auth()->user()->peran?->nama_peran }}</div>
                </div>
                <div class="dropdown-divider"></div>
                @if (Route::has('profil.edit'))
                    <a class="dropdown-item" href="{{ route('profil.edit') }}">Profil saya</a>
                @else
                    <span class="dropdown-item disabled d-flex justify-content-between align-items-center" aria-disabled="true">
                        Profil saya <small class="fl-segera">Segera</small>
                    </span>
                @endif
                <div class="dropdown-divider"></div>
                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalKeluar">Keluar</button>
            </div>
        </div>
    </div>
</header>
