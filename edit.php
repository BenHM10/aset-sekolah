<?php
include 'config/auth.php';
require_only_admin();
include 'config/koneksi.php';

$id = intval($_GET['id']);

$data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM aset WHERE id_aset=$id"));

if(isset($_POST['update'])){

    $kode = $_POST['kode_aset'];
    $nama = $_POST['nama_aset'];
    $merk = $_POST['merk'];
    $deskripsi = $_POST['deskripsi'];
    $kategori = $_POST['kategori'];
    $lokasi = $_POST['lokasi'];
    $tgl = $_POST['tanggal_input'];
    $harga = intval($_POST['harga']);
    $kondisi = $_POST['kondisi'];

    // CEK APAKAH KODE ASET SUDAH DIGUNAKAN OLEH ASET LAIN
    $cek_kode = mysqli_query($conn, "SELECT id_aset FROM aset WHERE kode_aset = '$kode' AND id_aset != $id");
    if(mysqli_num_rows($cek_kode) > 0){
        $error = "Kode aset '$kode' sudah terdaftar pada aset lain! Harap gunakan kode aset yang lain.";
    } else {
        // MENGHITUNG BERAPA LAMA BARANG SUDAH TERPAKAI (DALAM TAHUN)
        $today = new DateTime();
        $tgl_obj = new DateTime($tgl);
        $masa = $today->diff($tgl_obj)->y;

        // UPDATE ASET
        mysqli_query($conn, "
            UPDATE aset SET 
            kode_aset='$kode',
            nama_aset='$nama',
            merk='$merk',
            deskripsi='$deskripsi',
            kategori='$kategori',
            lokasi='$lokasi',
            tanggal_input='$tgl',
            masa_pakai='$masa',
            harga='$harga',
            kondisi='$kondisi'
            WHERE id_aset=$id
        ");

        // SIMPAN RIWAYAT
        $ket = "Aset diedit: $nama ($kategori) - Kondisi: $kondisi";
        $user = $_SESSION['admin'] ?? 'unknown';

        mysqli_query($conn, "
            INSERT INTO riwayat_aset (id_aset, aksi, user, keterangan)
            VALUES ($id, 'Edit', '$user', '$ket')
        ");

        header("Location: data-aset.php");
        exit;
    }
}

// HITUNG PENYUSUTAN UNTUK CEK KONDISI AWAL
$harga_awal = isset($data['harga']) ? intval($data['harga']) : 0;
$masa_pakai = isset($data['masa_pakai']) ? intval($data['masa_pakai']) : 0;
$persen_penyusutan = getPersentasePenyusutan($data['kategori'], $data['nama_aset'], $data['deskripsi'], $data['merk']);
$persen_total = min(100, $persen_penyusutan * $masa_pakai);
$nilai_penyusutan = ($harga_awal * $persen_total) / 100;
$nilai_akhir = $harga_awal - $nilai_penyusutan;

$status_umur = "Tidak valid";
if(!empty($data['tanggal_input']) && ($data['masa_pakai'] !== '' && $data['masa_pakai'] !== null)){
    $today = new DateTime();
    try {
        $tgl_val = new DateTime($data['tanggal_input']);
    } catch (Exception $e) {
        $tgl_val = null;
    }
    if($tgl_val){
        $batas = 5;
        if($data['kategori'] == 'Elektronik') $batas = 5;
        elseif($data['kategori'] == 'Furniture') $batas = 7;
        elseif($data['kategori'] == 'Kendaraan') $batas = 10;
        
        $tgl_expired = clone $tgl_val;
        $tgl_expired->modify("+$batas years");
        
        if($today >= $tgl_expired){
            $status_umur = "Perlu diganti";
        } else {
            $status_umur = "Baik";
        }
    }
}
$selected_kondisi = !empty($data['kondisi']) ? $data['kondisi'] : $status_umur;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Aset</title>

    <style>
        body{
            font-family:Arial;
            background:#f1f5f9;
            padding:20px;
        }

        form{
            background:white;
            padding:20px;
            border-radius:12px;
            width:400px;
            box-shadow:0 2px 10px rgba(0,0,0,0.08);
        }

        input,select,textarea{
            width:100%;
            padding:10px;
            margin-bottom:10px;
            border:1px solid #ddd;
            border-radius:8px;
            font-family: inherit;
        }

        button{
            width:100%;
            padding:10px;
            border:none;
            background:#0f172a;
            color:white;
            border-radius:8px;
            cursor:pointer;
        }
    </style>
</head>

<body>

<h2>Edit Aset</h2>

<form method="POST">
    <?php if(isset($error)): ?>
        <div style="background:#fee2e2; color:#991b1b; padding:12px; border-radius:8px; margin-bottom:15px; font-size:13px; border:1px solid #fecaca; font-weight:bold;">
            ⚠️ <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

<label>Kode Aset:</label>
<input type="text" name="kode_aset" value="<?= htmlspecialchars($data['kode_aset']); ?>" required>

<label>Nama Aset:</label>
<input type="text" name="nama_aset" value="<?= htmlspecialchars($data['nama_aset']); ?>" required>

<label>Merk Barang:</label>
<input type="text" name="merk" value="<?= htmlspecialchars($data['merk']); ?>" required>

<label>Deskripsi/Detail:</label>
<textarea name="deskripsi" rows="3"><?= htmlspecialchars($data['deskripsi']); ?></textarea>

<label>Kategori:</label>
<select name="kategori" required>
    <option value="Elektronik" <?= $data['kategori']=='Elektronik'?'selected':''; ?>>Elektronik</option>
    <option value="Furniture" <?= $data['kategori']=='Furniture'?'selected':''; ?>>Furniture</option>
    <option value="Kendaraan" <?= $data['kategori']=='Kendaraan'?'selected':''; ?>>Kendaraan</option>
    <option value="Lainnya" <?= $data['kategori']=='Lainnya'?'selected':''; ?>>Lainnya</option>
</select>

<label>Harga Barang:</label>
<input type="number" name="harga" value="<?= htmlspecialchars($data['harga']); ?>" required min="0">

<label>Kondisi Aset:</label>
<select name="kondisi" required>
    <option value="Baik" <?= $selected_kondisi=='Baik'?'selected':''; ?>>Baik</option>
    <option value="Perlu diganti" <?= $selected_kondisi=='Perlu diganti'?'selected':''; ?>>Perlu diganti</option>
    <option value="Rusak" <?= $selected_kondisi=='Rusak'?'selected':''; ?>>Rusak</option>
</select>

<label>Lokasi:</label>
<input type="text" name="lokasi" value="<?= htmlspecialchars($data['lokasi']); ?>" required>

<label>Tanggal Masuk:</label>
<input type="date" name="tanggal_input" value="<?= htmlspecialchars($data['tanggal_input']); ?>" required>

<button type="submit" name="update">Update</button>

</form>

</body>
</html>