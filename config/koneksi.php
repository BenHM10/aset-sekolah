<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "aset_sekolah";

$conn = mysqli_connect($host, $user, $pass, $db);

// Set timezone to Western Indonesian Time (WIB / GMT+7)
date_default_timezone_set('Asia/Jakarta');

// cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

/**
 * Mengambil persentase penyusutan berdasarkan kategori dan detail barang.
 * - Elektronik: 25%
 * - Furniture: 12,5%
 * - Kendaraan / Lainnya: 12,5%
 */
function getPersentasePenyusutan($kategori, $nama, $deskripsi = '', $merk = '') {
    $kategori = strtolower(trim($kategori));

    if ($kategori === 'elektronik') {
        return 25;
    } elseif ($kategori === 'furniture') {
        return 12.5;
    } elseif ($kategori === 'kendaraan') {
        return 12.5;
    }
    return 12.5;
}
?>