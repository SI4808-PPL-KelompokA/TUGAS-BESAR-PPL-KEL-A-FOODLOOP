<div class="modal fade"
     id="modalHapusNotifikasi{{ $item->id_notifikasi }}"
     tabindex="-1"
     aria-labelledby="judulHapusNotifikasi{{ $item->id_notifikasi }}"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center p-4">

                <div class="text-danger mb-3"
                     style="font-size: 56px;"
                     aria-hidden="true">
                    &#9888;
                </div>

                <h5 class="fw-bold mb-3"
                    id="judulHapusNotifikasi{{ $item->id_notifikasi }}">
                    Hapus Notifikasi?
                </h5>

                <p class="mb-2">
                    Apakah kamu yakin ingin menghapus notifikasi ini?
                </p>

                <p class="form-text mb-4">
                    Notifikasi yang sudah dihapus tidak dapat dikembalikan.
                </p>

                <div class="d-flex justify-content-center gap-2">
                    <button type="button"
                            class="btn btn-sekunder px-4"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <form action="{{ route('notifikasi.destroy', $item->id_notifikasi) }}"
                          method="POST">
                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                class="btn btn-danger px-4"
                                data-memproses>
                            Hapus
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
