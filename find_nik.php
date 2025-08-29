<?php
require 'vendor/autoload.php';
use Smalot\PdfParser\Parser;

// === Konfigurasi ===
$url = "https://mediacentrekpupare.wordpress.com/wp-content/uploads/2014/03/tps-48.pdf";
$targetNik = "5203096404940007";
$tempPdf = __DIR__ . "/temp.pdf";

// Download PDF
file_put_contents($tempPdf, file_get_contents($url));

// === Fungsi baca PDF teks ===
function extract_text_pdf($filePath) {
    try {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        return $pdf->getText();
    } catch (Exception $e) {
        return '';
    }
}

// === Fungsi OCR (jika PDF scan/gambar) ===
function ocr_pdf($filePath) {
    $tempImg = $filePath . "_page.png";
    $tempTxt = $filePath . "_ocr.txt";

    // Convert PDF halaman pertama jadi gambar
    exec("magick -density 300 \"$filePath\"[0] -depth 8 -strip -background white -alpha off \"$tempImg\"");

    // Jalankan Tesseract OCR
    exec("tesseract \"$tempImg\" \"$filePath\"_ocr");

    // Baca hasil OCR
    if (file_exists($tempTxt)) {
        return file_get_contents($tempTxt);
    }
    return '';
}

// === Eksekusi Parsing ===
$text = extract_text_pdf($tempPdf);

// Jika tidak ada teks, coba OCR
if (strlen(trim($text)) < 20) {
    $text = ocr_pdf($tempPdf);
}

// === Cari Baris yang Mengandung NIK ===
$lines = explode("\n", $text);
$found = [];

foreach ($lines as $line) {
    if (strpos($line, $targetNik) !== false) {
        $found[] = trim($line);
    }
}

// === Tampilkan Hasil ===
header('Content-Type: text/html; charset=UTF-8');
echo "<h3>Hasil pencarian NIK: <b>$targetNik</b></h3>";
if (!empty($found)) {
    echo "<ul>";
    foreach ($found as $row) {
        echo "<li><b>$row</b></li>";
    }
    echo "</ul>";
} else {
    echo "<p><b>Tidak ditemukan NIK tersebut dalam dokumen.</b></p>";
}
?>
