<?php
include 'config/auth.php';
require_admin();
include 'config/koneksi.php';

require 'vendor/autoload.php';

use Dompdf\Dompdf;

$dompdf = new Dompdf();

// ambil data aset
$data = mysqli_query($conn, "SELECT * FROM aset");

// fungsi status
function cekStatus($tgl, $kategori){
    $batas = 5;
    if($kategori == 'Elektronik') $batas = 5;
    elseif($kategori == 'Furniture') $batas = 7;
    elseif($kategori == 'Kendaraan') $batas = 10;

    $today = new DateTime();
    $tgl_expired = new DateTime($tgl);
    $tgl_expired->modify("+$batas years");

    return ($today >= $tgl_expired) ? "Perlu diganti" : "Baik";
}

// HTML PDF
$html = '
<h2 style="text-align:center;">Laporan Data Aset Sekolah Immanuel Kalasan</h2>
<p style="text-align:center;"></p>
<hr>

<table border="1" width="100%" cellspacing="0" cellpadding="5">
<tr style="background:#0f172a;color:white;">
    <th>No</th>
    <th>Kode</th>
    <th>Nama Aset</th>
    <th>Merk</th>
    <th>Kategori</th>
    <th>Tanggal Masuk</th>
    <th>Lokasi</th>
    <th>Harga</th>
    <th>Penyusutan</th>
    <th>Nilai Akhir</th>
    <th>Status</th>
    <th>Deskripsi</th>
</tr>
';

$no = 1;

while($row = mysqli_fetch_assoc($data)){

    $status = "Tidak Valid";
    $warna = "black";

    if(!empty($row['tanggal_input']) && ($row['masa_pakai'] !== '' && $row['masa_pakai'] !== null)){
        $status = cekStatus($row['tanggal_input'], $row['kategori']);
    }

    if(!empty($row['kondisi'])){
        $status = $row['kondisi'];
    }

    if($status == "Baik"){
        $warna = "green";
    } elseif($status == "Perlu diganti"){
        $warna = "orange";
    } elseif($status == "Rusak"){
        $warna = "red";
    }

    // HITUNG PENYUSUTAN (METODE GARIS LURUS PER TAHUN)
    $harga = isset($row['harga']) ? intval($row['harga']) : 0;
    $masa_pakai = isset($row['masa_pakai']) ? intval($row['masa_pakai']) : 0;
    $persen_penyusutan = getPersentasePenyusutan($row['kategori'], $row['nama_aset'], $row['deskripsi'], $row['merk']);
    $persen_total = min(100, $persen_penyusutan * $masa_pakai);
    $nilai_penyusutan = ($harga * $persen_total) / 100;
    $nilai_akhir = $harga - $nilai_penyusutan;

    $formatted_harga = "Rp " . number_format($harga, 0, ',', '.');
    $formatted_penyusutan = str_replace('.', ',', $persen_penyusutan) . "%/thn (Total " . str_replace('.', ',', $persen_total) . "% - Rp " . number_format($nilai_penyusutan, 0, ',', '.') . ")";
    $formatted_nilai_akhir = "Rp " . number_format($nilai_akhir, 0, ',', '.');
    $tgl_masuk = !empty($row['tanggal_input']) ? date('d-m-Y', strtotime($row['tanggal_input'])) : '-';

    $html .= "
    <tr>
        <td>{$no}</td>
        <td>{$row['kode_aset']}</td>
        <td>{$row['nama_aset']}</td>
        <td>{$row['merk']}</td>
        <td>{$row['kategori']}</td>
        <td>{$tgl_masuk}</td>
        <td>{$row['lokasi']}</td>
        <td>{$formatted_harga}</td>
        <td>{$formatted_penyusutan}</td>
        <td><strong>{$formatted_nilai_akhir}</strong></td>
        <td style='color:$warna;font-weight:bold;'>$status</td>
        <td><small>{$row['deskripsi']}</small></td>
    </tr>
    ";

    $no++;
}

$tgl_cetak = date('d-m-Y H:i');
$html .= "
</table>
<br>
<p style='text-align:right;'>Dicetak pada: <strong>{$tgl_cetak}</strong><br><small style='color:gray;'>Dicetak otomatis oleh sistem</small></p>
";

// load HTML ke DOMPDF
$dompdf->loadHtml($html);

// ukuran kertas (Landscape karena kolom banyak)
$dompdf->setPaper('A4', 'landscape');

// render PDF
$dompdf->render();

// download file
$dompdf->stream("laporan-aset.pdf", array("Attachment" => true));