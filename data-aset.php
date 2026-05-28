<?php
include 'config/auth.php';
require_login();
include 'config/koneksi.php';

$search = $_GET['search'] ?? '';
$kategori = $_GET['kategori'] ?? '';

$query = "SELECT * FROM aset WHERE 1=1";

if($search != ''){
    $query .= " AND (nama_aset LIKE '%$search%' OR kode_aset LIKE '%$search%')";
}

if($kategori != ''){
    $query .= " AND kategori = '$kategori'";
}

$data = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Data Aset</title>
    <link rel="stylesheet" href="assets/style.css">

    <style>
        .layout{
            display:flex;
        }
        .content{
            flex:1;padding:20px;
        }
        .box{
            background:white;padding:20px;border-radius:16px;box-shadow:0 2px 10px rgba(0,0,0,0.08);}

        .filter{
            display:flex;gap:10px;margin-bottom:15px;flex-wrap:wrap;
        }
        input,select{
            padding:10px;border:1px solid #ddd;border-radius:10px;
        }
        button{
            padding:10px 15px;border:none;border-radius:10px;background:#0f172a;color:white;cursor:pointer;
        }
        table{
            width:100%;border-collapse:collapse;margin-top:10px;
        }
        th,td{
            padding:10px;border-bottom:1px solid #ddd;text-align:left;
        }
        th{
            background:#0f172a;color:white;
        }
        .btn{
            padding:5px 10px;border-radius:6px;color:white;text-decoration:none;font-size:13px;
        }
        .edit{
            background:#2563eb;
        }
        .hapus{
            background:#ef4444;
        }
        .highlight-alert {
            background-color: #fff1f2 !important;
        }
        .highlight-alert td:first-child {
            border-left: 4px solid #f43f5e;
        }
    </style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<div class="content">

<h1>Data Aset</h1>

<div class="box">

<?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
    <div style="background:#dcfce7; color:#166534; padding:12px; border-radius:10px; margin-bottom:15px; font-size:13px; border:1px solid #bbf7d0; font-weight:bold;">
        ✅ Laporan kerusakan berhasil dikirim! Status aset kini diperbarui menjadi "Rusak".
    </div>
<?php endif; ?>

<!-- FILTER -->
<form method="GET" class="filter">

    <input type="text" name="search" placeholder="Cari nama aset..." value="<?= htmlspecialchars($search); ?>">

    <select name="kategori">
        <option value="">Semua Kategori</option>
        <option value="Elektronik" <?= $kategori=='Elektronik'?'selected':''; ?>>Elektronik</option>
        <option value="Furniture" <?= $kategori=='Furniture'?'selected':''; ?>>Furniture</option>
        <option value="Kendaraan" <?= $kategori=='Kendaraan'?'selected':''; ?>>Kendaraan</option>
        <option value="Lainnya" <?= $kategori=='Lainnya'?'selected':''; ?>>Lainnya</option>
    </select>

    <button type="submit">Filter</button>
</form>

<!-- TABLE -->
<table>
<tr>
    <th>No</th>
    <th>Kode</th>
    <th>Nama Aset & Merk</th>
    <th>Kategori</th>
    <th>Lokasi</th>
    <th>Harga</th>
    <th>Penyusutan</th>
    <th>Nilai Akhir</th>
    <th>Status</th>
    <th>Aksi</th>
</tr>

<?php
$no = 1;

if(mysqli_num_rows($data) > 0){

while($row = mysqli_fetch_assoc($data)){

    // DEFAULT STATUS
    $status = "<span style='color:gray;'>Tidak valid</span>";

    if(!empty($row['tanggal_input']) && ($row['masa_pakai'] !== '' && $row['masa_pakai'] !== null)){

        $today = new DateTime();

        try {
            $tgl = new DateTime($row['tanggal_input']);
        } catch (Exception $e) {
            $tgl = null;
        }

        if($tgl){
            // BATAS MASA PAKAI BERDASARKAN KATEGORI
            $batas = 5;
            if($row['kategori'] == 'Elektronik') $batas = 5;
            elseif($row['kategori'] == 'Furniture') $batas = 7;
            elseif($row['kategori'] == 'Kendaraan') $batas = 10;

            // hitung tanggal kedaluwarsa dengan menambahkan batas tahun
            $tgl_expired = clone $tgl;
            $tgl_expired->modify("+$batas years");

            if($today >= $tgl_expired){
                $status_label = "Perlu diganti";
            } else {
                $status_label = "Baik";
            }
        }
    }

    // Gunakan kondisi di database jika ada
    if(!empty($row['kondisi'])){
        $status_label = $row['kondisi'];
    }

    if(isset($status_label)){
        if($status_label == "Perlu diganti"){
            $status = "<span style='color:red;font-weight:bold;'>Perlu diganti</span>";
        } elseif($status_label == "Rusak"){
            $status = "<span style='color:orange;font-weight:bold;'>Rusak</span>";
        } elseif($status_label == "Baik"){
            $status = "<span style='color:green;font-weight:bold;'>Baik</span>";
        } else {
            $status = "<span style='color:gray;'>$status_label</span>";
        }
    }

    // HITUNG PENYUSUTAN (METODE GARIS LURUS PER TAHUN)
    $harga = isset($row['harga']) ? intval($row['harga']) : 0;
    $masa_pakai = isset($row['masa_pakai']) ? intval($row['masa_pakai']) : 0;
    $persen_penyusutan = getPersentasePenyusutan($row['kategori'], $row['nama_aset'], $row['deskripsi'], $row['merk']);
    $persen_total = min(100, $persen_penyusutan * $masa_pakai);
    $nilai_penyusutan = ($harga * $persen_total) / 100;
    $nilai_akhir = $harga - $nilai_penyusutan;

    // HIGHLIGHT IF NILAI AKHIR IS 0, RUSAK, OR PERLU DIGANTI
    $row_class = "";
    if($nilai_akhir == 0 || (isset($status_label) && ($status_label == "Rusak" || $status_label == "Perlu diganti"))){
        $row_class = "class='highlight-alert'";
    }
?>

<tr <?= $row_class; ?>>
    <td><?= $no++; ?></td>
    <td><small><?= $row['kode_aset']; ?></small></td>
    <td>
        <strong><?= $row['nama_aset']; ?></strong><br>
        <small style="color:gray;">Merk: <?= $row['merk']; ?></small><br>
        <small style="color:#666; font-style:italic;"><?= $row['deskripsi']; ?></small>
    </td>
    <td><?= $row['kategori']; ?></td>
    <td><?= $row['lokasi']; ?></td>
    <td>Rp <?= number_format($harga, 0, ',', '.'); ?></td>
    <td>
        <?= str_replace('.', ',', $persen_penyusutan); ?>% / thn<br>
        <small style="color:gray;">
            Total: <?= str_replace('.', ',', $persen_total); ?>%<br>
            (Rp <?= number_format($nilai_penyusutan, 0, ',', '.'); ?>)
        </small>
    </td>
    <td><strong>Rp <?= number_format($nilai_akhir, 0, ',', '.'); ?></strong></td>
    <td><?= $status; ?></td>

    <td>
        <?php if(($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="edit.php?id=<?= $row['id_aset']; ?>" class="btn edit">Edit</a>
        <a href="hapus.php?id=<?= $row['id_aset']; ?>" class="btn hapus" onclick="return confirm('Yakin?')">Hapus</a>
        <?php else: ?>
        <a href="lapor-kerusakan.php?id=<?= $row['id_aset']; ?>" class="btn hapus" style="background:#f97316;">⚠️ Lapor Rusak</a>
        <?php endif; ?>
    </td>
</tr>

<?php
}
} else {
    echo "<tr><td colspan='10'>Data tidak ditemukan</td></tr>";
}
?>

</table>

</div>

</div>

</div>

</body>
</html>