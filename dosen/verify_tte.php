<?php
/**
 * Endpoint QR TTE: menampilkan informasi TTE sebagai gambar JPEG.
 * Contoh URL: verify_tte.php?nama=Nama&perihal=Persetujuan&tanggal=2026-12-01T10%3A00%3A00.000Z
 * Catatan: prototype informasi, bukan tanda tangan elektronik tersertifikasi.
 */

date_default_timezone_set('Asia/Jakarta');

$nama = trim((string)($_GET['nama'] ?? ''));
$perihal = trim((string)($_GET['perihal'] ?? ''));
$tanggal = trim((string)($_GET['tanggal'] ?? ''));

if ($nama === '' || $perihal === '' || $tanggal === '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Informasi TTE tidak lengkap.');
}

if (!extension_loaded('gd')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Ekstensi PHP GD belum aktif. Aktifkan extension=gd pada php.ini.');
}

$nama = mb_substr($nama, 0, 120, 'UTF-8');
$perihal = mb_substr($perihal, 0, 300, 'UTF-8');
$timestamp = strtotime($tanggal);

if ($timestamp === false) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Tanggal TTE tidak valid.');
}

$bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tanggalTTE = date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
$jamTTE = date('H:i:s', $timestamp) . ' WIB';

$width = 1100;
$height = 720;
$image = imagecreatetruecolor($width, $height);
imageantialias($image, true);

$bg = imagecolorallocate($image, 241, 246, 255);
$white = imagecolorallocate($image, 255, 255, 255);
$blue = imagecolorallocate($image, 28, 91, 175);
$dark = imagecolorallocate($image, 25, 48, 82);
$text = imagecolorallocate($image, 62, 76, 98);
$muted = imagecolorallocate($image, 112, 127, 148);
$line = imagecolorallocate($image, 220, 229, 241);
$soft = imagecolorallocate($image, 231, 241, 255);

imagefill($image, 0, 0, $bg);
imagefilledrectangle($image, 55, 45, 1045, 675, $white);
imagefilledrectangle($image, 55, 45, 1045, 190, $blue);

$fontCandidates = [
    __DIR__ . '/fonts/DejaVuSans.ttf',
    'C:/Windows/Fonts/arial.ttf',
    '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'
];
$font = null;
foreach ($fontCandidates as $candidate) {
    if (is_file($candidate)) { $font = $candidate; break; }
}

function tteText($image, $font, $size, $x, $y, $color, $value) {
    if ($font !== null) {
        imagettftext($image, $size, 0, $x, $y, $color, $font, $value);
    } else {
        imagestring($image, 5, $x, $y - 15, $value, $color);
    }
}

function tteWrap($value, $maxChars = 76) {
    $value = preg_replace('/\s+/u', ' ', trim($value));
    return explode("\n", wordwrap($value, $maxChars, "\n", true));
}

tteText($image, $font, 30, 105, 112, $white, 'INFORMASI TANDA TANGAN ELEKTRONIK');
tteText($image, $font, 17, 105, 153, $white, 'Informasi penandatanganan dokumen');

imagefilledrectangle($image, 105, 220, 330, 265, $soft);
tteText($image, $font, 16, 128, 249, $blue, 'INFORMASI TTE');

tteText($image, $font, 16, 105, 320, $muted, 'NAMA PENANDATANGAN');
tteText($image, $font, 25, 105, 365, $dark, $nama);
imageline($image, 105, 395, 995, 395, $line);

tteText($image, $font, 16, 105, 445, $muted, 'PERIHAL');
$lines = tteWrap($perihal, 76);
$y = 490;
foreach (array_slice($lines, 0, 3) as $lineText) {
    tteText($image, $font, 19, 105, $y, $text, $lineText);
    $y += 38;
}
if (count($lines) > 3) {
    tteText($image, $font, 16, 105, $y, $muted, '...');
}

imageline($image, 105, 590, 995, 590, $line);
tteText($image, $font, 15, 105, 630, $muted, 'WAKTU PEMBUATAN TTE');
tteText($image, $font, 18, 390, 630, $dark, $tanggalTTE . ' - ' . $jamTTE);
tteText($image, $font, 13, 105, 655, $muted, 'Ditampilkan berdasarkan informasi yang tercantum pada QR Code.');

header('Content-Type: image/jpeg');
header('Content-Disposition: inline; filename="informasi-tte.jpg"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
imagejpeg($image, null, 92);
imagedestroy($image);
exit;
