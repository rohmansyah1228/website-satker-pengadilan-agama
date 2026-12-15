<?php
/**
 * Tabel ketentuan ukuran gambar Slider Beranda (dipanggil dari formulir slide).
 * cm dihitung pada 96 dpi (standar layar & Canva). Desain beresolusi lebih tinggi (mis. 300 dpi) tetap boleh:
 * website mengecilkannya otomatis, hasilnya justru lebih tajam.
 */
$rows = [
    ['Foto latar', '1600 × 700', '42,3 × 18,5', 'Foto kegiatan/gedung <strong>tanpa tulisan</strong>. Bagian penting di tengah; sisi kiri tertutup judul.'],
    ['Gambar di samping', '1200 × 800', '31,8 × 21,2', 'Tangkapan layar aplikasi, ilustrasi, logo layanan. <strong>Boleh bertulisan</strong>.'],
    ['Utuh (poster/spanduk)', '1600 × 500<br>atau 1600 × 700', '42,3 × 13,2<br>atau 42,3 × 18,5', 'Banner yang <strong>sudah berisi judul & tulisan</strong>; tampil utuh tanpa terpotong. 1600 × 500 (3,2 : 1) paling pas di layar komputer; 1920 × 600 juga boleh (dikecilkan otomatis). Kosongkan teks tombol agar tidak menutupi tulisan.'],
    ['Gambar khusus HP', '1080 × 810<br>atau 1080 × 1080', '28,6 × 21,4<br>atau 28,6 × 28,6', 'Versi HP dari spanduk/infografis lebar agar tulisannya terbaca. Opsional.'],
];
?>
<details class="mb-3 border rounded-3 bg-white" open>
    <summary class="px-3 py-2 fw-semibold text-pa-primary"><i class="bi bi-rulers me-1" aria-hidden="true"></i> Ketentuan ukuran gambar slider</summary>
    <div class="px-3 pb-3">
        <div class="table-responsive">
            <table class="table table-sm align-middle small mb-2">
                <thead class="table-light"><tr><th scope="col">Tampilan gambar</th><th scope="col" class="text-nowrap">Piksel (px)</th><th scope="col" class="text-nowrap">Sentimeter (cm)</th><th scope="col">Isi gambar</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as [$m, $px, $cm, $isi]): ?>
                        <tr><th scope="row" class="fw-semibold"><?= $m ?></th><td class="text-nowrap"><?= $px ?></td><td class="text-nowrap"><?= $cm ?></td><td><?= $isi ?></td></tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <ul class="small text-secondary mb-0 ps-3">
            <li>Ukuran cm berlaku pada resolusi 96 dpi (standar layar &amp; Canva). Desain 150–300 dpi dengan ukuran cm yang sama juga boleh, hasilnya lebih tajam.</li>
            <li>Yang terpenting adalah <strong>perbandingan panjang : tinggi</strong>, mis. 16 : 7 untuk Foto latar (boleh 32 × 14 cm, 48 × 21 cm, dst.).</li>
            <li><strong>Foto latar</strong> memenuhi slide sehingga tepinya bisa terpotong (bentuk layar berbeda-beda); letakkan objek penting di tengah. Spanduk bertulisan pakai <strong>Utuh</strong>.</li>
            <li>Format JPG, PNG, atau WebP, maksimal 8 MB (dikompres otomatis). Slide boleh tanpa gambar (latar hijau berisi tulisan).</li>
        </ul>
    </div>
</details>
