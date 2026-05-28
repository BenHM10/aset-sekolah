<?php
include 'config/auth.php';
require_admin();
include 'config/koneksi.php';

$search = $_GET['search'] ?? '';
$kategori = $_GET['kategori'] ?? '';

$query_str = "SELECT * FROM aset WHERE 1=1";
if($search != ''){
    $query_str .= " AND (nama_aset LIKE '%$search%' OR kode_aset LIKE '%$search%')";
}
if($kategori != ''){
    $query_str .= " AND kategori = '$kategori'";
}
$query_str .= " ORDER BY id_aset ASC";
$data_terbaru = mysqli_query($conn, $query_str);
$total = mysqli_num_rows($data_terbaru);

function cekStatus($tgl, $kategori_aset){
    $batas = 5;
    if($kategori_aset == 'Elektronik') $batas = 5;
    elseif($kategori_aset == 'Furniture') $batas = 7;
    elseif($kategori_aset == 'Kendaraan') $batas = 10;

    $today = new DateTime();
    $tgl_expired = new DateTime($tgl);
    $tgl_expired->modify("+$batas years");

    return ($today >= $tgl_expired) ? "Perlu diganti" : "Baik";
}

$elektronik = 0;
$furniture = 0;
$kendaraan = 0;
$lainnya = 0;

$baik = 0;
$perlu_diganti = 0;
$rusak = 0;
$harga_baik = 0;
$harga_perlu_diganti = 0;
$harga_rusak = 0;
$nilai_sekarang_baik = 0;
$nilai_sekarang_perlu_diganti = 0;
$nilai_sekarang_rusak = 0;

while($row = mysqli_fetch_assoc($data_terbaru)){
    // Hitung Kategori
    if($row['kategori'] == 'Elektronik') $elektronik++;
    elseif($row['kategori'] == 'Furniture') $furniture++;
    elseif($row['kategori'] == 'Kendaraan') $kendaraan++;
    else $lainnya++;

    $status = "Tidak valid";
    if(!empty($row['tanggal_input']) && ($row['masa_pakai'] !== '' && $row['masa_pakai'] !== null)){
        $status = cekStatus($row['tanggal_input'], $row['kategori']);
    }

    if (!empty($row['kondisi'])) {
        $status = $row['kondisi'];
    }

    // hitung harga & penyusutan
    $harga = isset($row['harga']) ? intval($row['harga']) : 0;
    $masa_pakai = isset($row['masa_pakai']) ? intval($row['masa_pakai']) : 0;
    $persen_penyusutan = getPersentasePenyusutan($row['kategori'], $row['nama_aset'], $row['deskripsi'], $row['merk']);
    $persen_total = min(100, $persen_penyusutan * $masa_pakai);
    $nilai_penyusutan = ($harga * $persen_total) / 100;
    $nilai_akhir = $harga - $nilai_penyusutan;

    if($status == "Baik"){
        $baik++;
        $harga_baik += $harga;
        $nilai_sekarang_baik += $nilai_akhir;
    } elseif($status == "Perlu diganti"){
        $perlu_diganti++;
        $harga_perlu_diganti += $harga;
        $nilai_sekarang_perlu_diganti += $nilai_akhir;
    } elseif($status == "Rusak"){
        $rusak++;
        $harga_rusak += $harga;
        $nilai_sekarang_rusak += $nilai_akhir;
    }
}

$total_harga_awal = $harga_baik + $harga_perlu_diganti + $harga_rusak;
$total_nilai_sekarang = $nilai_sekarang_baik + $nilai_sekarang_perlu_diganti + $nilai_sekarang_rusak;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Aset</title>
    <link rel="stylesheet" href="assets/style.css">

    <style>
        body{
            margin:0;
            font-family:Arial;
            background:#f1f5f9;
        }

        .layout{display:flex;}
        .content{flex:1;padding:20px;}

        h1{margin-bottom:5px;}
        p{color:#64748b;margin-bottom:20px;}

        .grid-cards{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:15px;
            margin-bottom:25px;
        }

        .card-modern{
            background:white;
            padding:18px;
            border-radius:18px;
            box-shadow:0 4px 12px rgba(0,0,0,0.06);
        }

        .card-title{
            font-size:14px;
            color:#64748b;
        }

        .card-value{
            font-size:28px;
            font-weight:bold;
            margin-top:8px;
        }

        .table-wrapper{
            background:white;
            padding:20px;
            border-radius:18px;
            box-shadow:0 4px 12px rgba(0,0,0,0.06);
            margin-bottom: 25px;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        th{
            text-align:left;
            padding:12px;
            background:#f8fafc;
            font-size:14px;
        }

        td{
            padding:12px;
            border-bottom:1px solid #eee;
            font-size:14px;
        }

        .status{
            padding:5px 10px;
            border-radius:999px;
            font-size:12px;
            font-weight:bold;
        }

        .baik{ background:#dcfce7; color:#166534; }
        .perlu-diganti{ background:#ffedd5; color:#c2410c; }
        .rusak{ background:#fee2e2; color:#991b1b; }

        .btn{
            padding:10px 14px;
            background:#0f172a;
            color:white;
            border-radius:10px;
            text-decoration:none;
            font-size:13px;
            display:inline-block;
            border:none;
            cursor:pointer;
        }

        .header-action {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .filter{ display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap; background:white; padding:15px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.04); }
        .filter input, .filter select{ padding:10px; border:1px solid #ddd; border-radius:10px; min-width:200px; }
        .filter button{ padding:10px 15px; border:none; border-radius:10px; background:#0f172a; color:white; cursor:pointer; }

        @media print {
            .sidebar, .btn, .header-action, .filter { display: none !important; }
            .content { padding: 0 !important; }
            .card-modern { border: 1px solid #ddd; box-shadow: none; break-inside: avoid; }
        }
    </style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<div class="content">

<div class="header-action">
    <div>
        <h1 style="margin-top:0;">Laporan Aset Sekolah</h1>
        <p style="margin-bottom:0;">Ringkasan kondisi dan kategori aset</p>
    </div>
    <div>
        <a href="export-laporan.php" class="btn">Export PDF</a>
        <button onclick="window.print()" class="btn">Print Laporan</button>
    </div>
</div>

<form method="GET" class="filter">
    <input type="text" name="search" placeholder="Cari nama atau kode aset..." value="<?= htmlspecialchars($search); ?>">
    <select name="kategori">
        <option value="">Semua Kategori</option>
        <option value="Elektronik" <?= $kategori=='Elektronik'?'selected':''; ?>>Elektronik</option>
        <option value="Furniture" <?= $kategori=='Furniture'?'selected':''; ?>>Furniture</option>
        <option value="Kendaraan" <?= $kategori=='Kendaraan'?'selected':''; ?>>Kendaraan</option>
        <option value="Lainnya" <?= $kategori=='Lainnya'?'selected':''; ?>>Lainnya</option>
    </select>
    <button type="submit">Filter Laporan</button>
</form>

<!-- CARD -->
<div class="grid-cards">
    <div class="card-modern">
        <div class="card-title">Total Aset</div>
        <div class="card-value"><?= $total ?></div>
    </div>
    <div class="card-modern">
        <div class="card-title">Aset Baik</div>
        <div class="card-value"><?= $baik ?></div>
    </div>
    <div class="card-modern">
        <div class="card-title">Aset Perlu diganti</div>
        <div class="card-value"><?= $perlu_diganti ?></div>
    </div>
    <div class="card-modern">
        <div class="card-title">Aset Rusak</div>
        <div class="card-value"><?= $rusak ?></div>
    </div>
</div>

<div class="grid-cards">
    <div class="card-modern">
        <div class="card-title">Elektronik</div>
        <div class="card-value"><?= $elektronik ?></div>
    </div>
    <div class="card-modern">
        <div class="card-title">Furniture</div>
        <div class="card-value"><?= $furniture ?></div>
    </div>
    <div class="card-modern">
        <div class="card-title">Kendaraan</div>
        <div class="card-value"><?= $kendaraan ?></div>
    </div>
    <div class="card-modern">
        <div class="card-title">Lainnya</div>
        <div class="card-value"><?= $lainnya ?></div>
    </div>
</div>

<div class="grid-cards">
    <div class="card-modern" style="background:linear-gradient(135deg,#1e3a5f,#2563eb);color:white;">
        <div class="card-title" style="color:#93c5fd;">Total Nilai Awal</div>
        <div class="card-value" style="font-size:20px;">Rp <?= number_format($total_harga_awal, 0, ',', '.') ?></div>
    </div>
    <div class="card-modern" style="background:linear-gradient(135deg,#064e3b,#10b981);color:white;">
        <div class="card-title" style="color:#6ee7b7;">Total Nilai Sekarang</div>
        <div class="card-value" style="font-size:20px;">Rp <?= number_format($total_nilai_sekarang, 0, ',', '.') ?></div>
    </div>
</div>

<!-- TABLE DATA ASET -->
<div class="table-wrapper">
    <h2 style="margin-bottom:15px; font-size:16px;">Detail Data Aset</h2>
    <table>
        <tr>
            <th>No</th>
            <th>Kode</th>
            <th>Nama</th>
            <th>Kategori</th>
            <th>Lokasi</th>
            <th>Harga Awal</th>
            <th>Setelah Penyusutan</th>
            <th>Status</th>
        </tr>
        <?php
        $no = 1;
        mysqli_data_seek($data_terbaru, 0);
        while($row = mysqli_fetch_assoc($data_terbaru)){
            $status_html = "<span class='status' style='background:#e5e7eb;color:#111'>Tidak valid</span>";

            if(!empty($row['tanggal_input']) && ($row['masa_pakai'] !== '' && $row['masa_pakai'] !== null)){
                $st = cekStatus($row['tanggal_input'], $row['kategori']);
                if(!empty($row['kondisi'])){
                    $st = $row['kondisi'];
                }
                if($st == "Rusak"){
                    $status_html = "<span class='status rusak'>Rusak</span>";
                } elseif($st == "Perlu diganti"){
                    $status_html = "<span class='status perlu-diganti'>Perlu diganti</span>";
                } else {
                    $status_html = "<span class='status baik'>Baik</span>";
                }
            } elseif(!empty($row['kondisi'])) {
                $st = $row['kondisi'];
                if($st == "Rusak"){
                    $status_html = "<span class='status rusak'>Rusak</span>";
                } elseif($st == "Perlu diganti"){
                    $status_html = "<span class='status perlu-diganti'>Perlu diganti</span>";
                } else {
                    $status_html = "<span class='status baik'>Baik</span>";
                }
            }

            $harga_tabel = isset($row['harga']) ? intval($row['harga']) : 0;
            $masa_pakai_tabel = isset($row['masa_pakai']) ? intval($row['masa_pakai']) : 0;
            $persen_penyusutan_tabel = getPersentasePenyusutan($row['kategori'], $row['nama_aset'], $row['deskripsi'], $row['merk']);
            $persen_total_tabel = min(100, $persen_penyusutan_tabel * $masa_pakai_tabel);
            $nilai_penyusutan_tabel = ($harga_tabel * $persen_total_tabel) / 100;
            $nilai_akhir_tabel = $harga_tabel - $nilai_penyusutan_tabel;
        ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= $row['kode_aset']; ?></td>
            <td><?= $row['nama_aset']; ?></td>
            <td><?= $row['kategori']; ?></td>
            <td><?= $row['lokasi']; ?></td>
            <td>Rp <?= number_format($harga_tabel, 0, ',', '.'); ?></td>
            <td><strong>Rp <?= number_format($nilai_akhir_tabel, 0, ',', '.'); ?></strong></td>
            <td><?= $status_html; ?></td>
        </tr>
        <?php } ?>
    </table>
</div>

</body>
</html>