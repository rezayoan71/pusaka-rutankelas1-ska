<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Mengunduh aset frontend sekali saja ke public/vendor, sehingga aplikasi
 * tidak lagi bergantung pada CDN (bisa berjalan di jaringan internal/offline).
 *
 * Pakai:  php artisan assets:install        (tambah --force untuk unduh ulang)
 */
class InstallAssets extends Command
{
    protected $signature = 'assets:install {--force : Unduh ulang walau file sudah ada}';

    protected $description = 'Unduh aset frontend (AdminLTE, Bootstrap, jQuery, Font Awesome, Select2, font) ke public/vendor';

    private const CDN = 'https://cdn.jsdelivr.net/npm/';

    /** @return array<string,string> sumber (relatif ke CDN) => tujuan (relatif ke public/vendor) */
    private function daftarFile(): array
    {
        $files = [
            'admin-lte@3.2.0/dist/css/adminlte.min.css' => 'adminlte/css/adminlte.min.css',
            'admin-lte@3.2.0/dist/js/adminlte.min.js' => 'adminlte/js/adminlte.min.js',
            'bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js' => 'bootstrap/js/bootstrap.bundle.min.js',
            'jquery@3.6.4/dist/jquery.min.js' => 'jquery/jquery.min.js',
            '@fortawesome/fontawesome-free@5.15.4/css/all.min.css' => 'fontawesome/css/all.min.css',

            // Kolom pegawai yang bisa dicari di form arsip
            'select2@4.1.0-rc.0/dist/js/select2.min.js' => 'select2/js/select2.min.js',
            'select2@4.1.0-rc.0/dist/css/select2.min.css' => 'select2/css/select2.min.css',
            '@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css' => 'select2/css/select2-bootstrap4.min.css',
        ];

        // Font ikon Font Awesome (struktur folder harus sama dengan all.min.css: ../webfonts/)
        foreach (['fa-solid-900', 'fa-regular-400', 'fa-brands-400'] as $nama) {
            foreach (['woff2', 'woff', 'ttf'] as $ext) {
                $files["@fortawesome/fontawesome-free@5.15.4/webfonts/{$nama}.{$ext}"] = "fontawesome/webfonts/{$nama}.{$ext}";
            }
        }

        // Font Plus Jakarta Sans (huruf latin cukup untuk bahasa Indonesia)
        foreach ([400, 500, 600, 700, 800] as $berat) {
            $files["@fontsource/plus-jakarta-sans@5/files/plus-jakarta-sans-latin-{$berat}-normal.woff2"]
                = "fonts/files/plus-jakarta-sans-latin-{$berat}-normal.woff2";
        }

        return $files;
    }

    public function handle(): int
    {
        $root = public_path('vendor');
        $gagal = [];
        $unduh = 0;
        $lewat = 0;

        foreach ($this->daftarFile() as $sumber => $tujuan) {
            $path = $root . '/' . $tujuan;

            if (! $this->option('force') && File::exists($path) && File::size($path) > 0) {
                $lewat++;
                continue;
            }

            try {
                $respon = Http::timeout(60)->retry(2, 500, throw: false)->get(self::CDN . $sumber);
            } catch (\Throwable $e) {
                $gagal[] = [$sumber, $e->getMessage()];
                continue;
            }

            if (! $respon->successful() || $respon->body() === '') {
                $gagal[] = [$sumber, 'HTTP ' . $respon->status()];
                continue;
            }

            File::ensureDirectoryExists(dirname($path));
            File::put($path, $respon->body());
            $unduh++;
            $this->line("  <info>unduh</info> {$tujuan}");
        }

        $this->bersihkanImporRemote($root . '/adminlte/css/adminlte.min.css');
        $this->tulisCssFont($root . '/fonts/plus-jakarta-sans.css');

        $this->newLine();
        $this->info("Selesai: {$unduh} file diunduh, {$lewat} dilewati (sudah ada).");

        if ($gagal) {
            $this->newLine();
            $this->error(count($gagal) . ' file gagal diunduh:');
            foreach ($gagal as [$sumber, $alasan]) {
                $this->line("  - {$sumber} ({$alasan})");
            }
            $this->line('Periksa koneksi internet lalu jalankan ulang perintah ini.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** Hapus @import url(https://...) di CSS AdminLTE agar tidak memanggil Google Fonts. */
    private function bersihkanImporRemote(string $path): void
    {
        if (! File::exists($path)) {
            return;
        }

        $css = File::get($path);
        $bersih = preg_replace('/@import\s+url\(\s*["\']?https?:[^)]*\)\s*;?/i', '', $css);

        if ($bersih !== null && $bersih !== $css) {
            File::put($path, $bersih);
            $this->line('  <info>bersih</info> @import remote dihapus dari adminlte.min.css');
        }
    }

    private function tulisCssFont(string $path): void
    {
        $css = "/* Dibuat otomatis oleh php artisan assets:install */\n";

        foreach ([400, 500, 600, 700, 800] as $berat) {
            $css .= "@font-face{font-family:'Plus Jakarta Sans';font-style:normal;font-weight:{$berat};"
                . "font-display:swap;src:url('files/plus-jakarta-sans-latin-{$berat}-normal.woff2') format('woff2');}\n";
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $css);
    }
}
