{{-- Skrip kecil untuk komponen bersama. Dimuat oleh layouts.app dan layouts.tamu. --}}
<script>
    // Kotak unggah berkas (.fl-unggah): tampilkan nama berkas dan sorot saat berkas diseret.
    document.querySelectorAll('.fl-unggah').forEach(function (kotak) {
        const input = kotak.querySelector('input[type="file"]');
        if (!input) return;

        const tampilkan = function () {
            if (input.files.length) {
                kotak.setAttribute('data-berkas', Array.from(input.files).map(function (f) { return f.name; }).join(', '));
            } else {
                kotak.removeAttribute('data-berkas');
            }
        };

        input.addEventListener('change', tampilkan);
        ['dragenter', 'dragover'].forEach(function (nama) {
            kotak.addEventListener(nama, function () { kotak.classList.add('diseret'); });
        });
        ['dragleave', 'drop'].forEach(function (nama) {
            kotak.addEventListener(nama, function () { kotak.classList.remove('diseret'); });
        });
        tampilkan();
    });
</script>
