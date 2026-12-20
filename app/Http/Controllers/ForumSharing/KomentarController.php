<?php

namespace App\Http\Controllers\ForumSharing;

use App\Http\Controllers\Controller;
use App\Models\Komentar;
use App\Models\PostinganSharing;
use Illuminate\Http\Request;

class KomentarController extends Controller
{
    public function store(Request $request, PostinganSharing $postingan)
    {
        abort_unless(
            $postingan->bolehDikomentariOleh(auth()->id()),
            403,
            'Kamu tidak dapat berkomentar dengan status klaim atau postingan saat ini.'
        );

        $data = $request->validate(
            ['isi_komentar' => ['required', 'string', 'max:1000']],
            __('forum_sharing.komentar', [], 'id')
        );

        $postingan->komentar()->create([
            'id_penulis' => auth()->id(),
            'isi_komentar' => $data['isi_komentar'],
        ]);

        return redirect()->route('forum.show', $postingan)
            ->with('sukses', 'Komentar berhasil ditambahkan.');
    }

    public function destroy(PostinganSharing $postingan, Komentar $komentar)
    {
        abort_unless(
            (int) $komentar->id_postingan_sharing === (int) $postingan->id_postingan_sharing,
            404
        );

        abort_unless(
            (int) $komentar->id_penulis === (int) auth()->id(),
            403,
            'Anda tidak dapat menghapus komentar milik pengguna lain.'
        );

        $komentar->delete();

        return redirect()->route('forum.show', $postingan)
            ->with('sukses', 'Komentar berhasil dihapus.');
    }
}
