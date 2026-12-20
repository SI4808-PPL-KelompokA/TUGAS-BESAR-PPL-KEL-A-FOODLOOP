@if (session('sukses') || session('galat') || $errors->any())
    @php
        $adaKesalahan = session('galat') || $errors->any();
    @endphp

    <div class="modal fade"
         id="modalPesanModerasi"
         tabindex="-1"
         aria-labelledby="judulPesanModerasi"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center p-4">

                    <div class="{{ $adaKesalahan ? 'text-danger' : 'text-success' }} mb-3"
                         style="font-size: 56px;"
                         aria-hidden="true">

                        @if ($adaKesalahan)
                            &#10005;
                        @else
                            &#10003;
                        @endif

                    </div>

                    <h5 class="fw-bold mb-3"
                        id="judulPesanModerasi">

                        @if ($adaKesalahan)
                            Terjadi Kesalahan
                        @else
                            Berhasil
                        @endif

                    </h5>

                    @if (session('sukses'))
                        <p class="mb-3">
                            {{ session('sukses') }}
                        </p>
                    @endif

                    @if (session('galat'))
                        <p class="mb-3">
                            {{ session('galat') }}
                        </p>
                    @endif

                    @if ($errors->any())
                        <div class="mb-3">
                            @foreach ($errors->all() as $error)
                                <p class="mb-1">{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <button type="button"
                            class="btn {{ $adaKesalahan ? 'btn-danger' : 'btn-success' }} px-5"
                            data-bs-dismiss="modal">
                        OK
                    </button>

                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            const modalElement = document.getElementById(
                'modalPesanModerasi'
            );

            if (modalElement && window.bootstrap) {
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            }
        });
    </script>
@endif