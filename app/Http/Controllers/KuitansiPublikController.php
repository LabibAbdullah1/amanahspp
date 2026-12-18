<?php

namespace App\Http\Controllers;

use App\Models\TransaksiPembayaran;
use App\Support\FormatHelper;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class KuitansiPublikController extends Controller
{
    public function show(TransaksiPembayaran $transaksi): View
    {
        $transaksi->load([
            'santri',
            'pengguna',
            'detailPembayaran.tagihan.riwayat.kelas',
        ]);

        $bulanListText = $transaksi->detailPembayaran
            ->map(fn ($d) => FormatHelper::namaBulan($d->tagihan->bulan).' '.$d->tagihan->tahun)
            ->implode(', ');

        $ogImageUrl = URL::temporarySignedRoute(
            'kuitansi.publik.image',
            now()->addDays(30),
            ['transaksi' => $transaksi->id_transaksi]
        );

        return view('transaksi.public', compact('transaksi', 'bulanListText', 'ogImageUrl'));
    }

    /**
     * Menghasilkan gambar pratinjau PNG 1200x630 untuk Open Graph (WhatsApp link preview).
     */
    public function previewImage(TransaksiPembayaran $transaksi): Response
    {
        $transaksi->load(['santri', 'detailPembayaran.tagihan']);

        $width = 1200;
        $height = 630;
        $img = imagecreatetruecolor($width, $height);

        $bgCanvas = imagecolorallocate($img, 238, 245, 240);
        $emeraldDark = imagecolorallocate($img, 6, 78, 59);
        $emeraldPrimary = imagecolorallocate($img, 4, 120, 87);
        $white = imagecolorallocate($img, 255, 255, 255);
        $inkDark = imagecolorallocate($img, 15, 41, 30);
        $inkMuted = imagecolorallocate($img, 51, 82, 68);
        $badgeBg = imagecolorallocate($img, 209, 250, 229);
        $border = imagecolorallocate($img, 199, 222, 201);

        imagefilledrectangle($img, 0, 0, $width, $height, $bgCanvas);
        imagefilledrectangle($img, 50, 45, $width - 50, $height - 45, $white);
        imagerectangle($img, 50, 45, $width - 50, $height - 45, $border);

        // Header hijau zamrud
        imagefilledrectangle($img, 50, 45, $width - 50, 175, $emeraldDark);

        // Gunakan font TTF sistem jika tersedia, atau fallback built-in GD font
        $fontPath = 'C:\\Windows\\Fonts\\arialbd.ttf';
        $fontRegular = 'C:\\Windows\\Fonts\\arial.ttf';
        $hasTtf = file_exists($fontPath) && file_exists($fontRegular);

        $bulanText = $transaksi->detailPembayaran
            ->map(fn ($d) => FormatHelper::namaBulan($d->tagihan->bulan).' '.$d->tagihan->tahun)
            ->implode(', ');

        $institutionUpper = strtoupper((string) config('app.institution'));
        $appNameUpper = strtoupper((string) config('app.name'));

        if ($hasTtf) {
            imagettftext($img, 20, 0, 90, 95, $badgeBg, $fontRegular, mb_strimwidth("{$institutionUpper} - {$appNameUpper}", 0, 46, '...'));
            imagettftext($img, 32, 0, 90, 145, $white, $fontPath, 'KUITANSI PEMBAYARAN SPP');

            // Badge LUNAS
            imagefilledrectangle($img, 930, 82, 1110, 138, $emeraldPrimary);
            imagettftext($img, 22, 0, 968, 120, $white, $fontPath, 'LUNAS');

            imagettftext($img, 22, 0, 90, 240, $inkMuted, $fontRegular, 'No. Kuitansi');
            imagettftext($img, 26, 0, 350, 240, $emeraldPrimary, $fontPath, $transaksi->no_kuitansi);

            imagettftext($img, 22, 0, 90, 305, $inkMuted, $fontRegular, 'Nama Santri');
            imagettftext($img, 26, 0, 350, 305, $inkDark, $fontPath, ($transaksi->santri?->nama_lengkap ?? '-').' (NIS '.($transaksi->santri?->nis ?? '-').')');

            imagettftext($img, 22, 0, 90, 370, $inkMuted, $fontRegular, 'Bulan');
            imagettftext($img, 22, 0, 350, 370, $inkDark, $fontRegular, mb_strimwidth($bulanText, 0, 48, '...'));

            imagettftext($img, 22, 0, 90, 435, $inkMuted, $fontRegular, 'Tanggal Bayar');
            imagettftext($img, 22, 0, 350, 435, $inkDark, $fontRegular, $transaksi->tanggal_bayar->format('d/m/Y').' ('.strtoupper($transaksi->metode_bayar).')');

            imageline($img, 90, 475, $width - 90, 475, $border);
            imagettftext($img, 24, 0, 90, 535, $inkDark, $fontPath, 'Total Dibayar');
            imagettftext($img, 36, 0, 350, 540, $emeraldPrimary, $fontPath, FormatHelper::rupiah($transaksi->total_bayar));
        } else {
            imagestring($img, 5, 90, 95, 'KUITANSI PEMBAYARAN SPP - AMANAHSPP MDA (LUNAS)', $white);
            imagestring($img, 5, 90, 230, 'No. Kuitansi : '.$transaksi->no_kuitansi, $emeraldPrimary);
            imagestring($img, 5, 90, 280, 'Santri       : '.($transaksi->santri?->nama_lengkap ?? '-'), $inkDark);
            imagestring($img, 5, 90, 330, 'Bulan        : '.$bulanText, $inkDark);
            imagestring($img, 5, 90, 380, 'Total        : '.FormatHelper::rupiah($transaksi->total_bayar), $emeraldPrimary);
        }

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
