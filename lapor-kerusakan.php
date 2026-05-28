<?php
include 'config/auth.php';
require_login();
include 'config/koneksi.php';

$id = intval($_GET['id']);

// Ambil data aset
$query = mysqli_query($conn, "SELECT * FROM aset WHERE id_aset=$id");
$data = mysqli_fetch_assoc($query);

if(!$data){
    header("Location: data-aset.php");
    exit;
}

if(isset($_POST['lapor'])){
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi_kerusakan']);
    $user = $_SESSION['admin'] ?? 'unknown';

    // 1. Update kondisi aset menjadi "Rusak"
    mysqli_query($conn, "
        UPDATE aset SET 
        kondisi='Rusak'
        WHERE id_aset=$id
    ");

    // 2. Simpan catatan ke riwayat_aset
    $ket = "Kerusakan dilaporkan oleh $user: $deskripsi";
    mysqli_query($conn, "
        INSERT INTO riwayat_aset (id_aset, aksi, user, keterangan)
        VALUES ($id, 'Edit', '$user', '$ket')
    ");

    header("Location: data-aset.php?status=success");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporkan Kerusakan Aset</title>
    <link rel="stylesheet" href="assets/style.css">

    <style>
        .layout{
            display:flex;
        }
        .content{
            flex:1;
            padding:20px;
        }
        .form-box{
            background:white;
            padding:25px;
            border-radius:16px;
            width:450px;
            box-shadow:0 4px 12px rgba(0,0,0,0.06);
            margin-top: 15px;
        }
        input, select, textarea{
            width:100%;
            padding:12px;
            margin-bottom:15px;
            border:1px solid #ddd;
            border-radius:10px;
            font-family: inherit;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
        }
        button{
            width:100%;
            padding:12px;
            background:#ef4444;
            color:white;
            border:none;
            border-radius:10px;
            cursor:pointer;
            font-weight: bold;
            font-size: 14px;
            transition: background 0.2s;
        }
        button:hover{
            background:#dc2626;
        }
        .info-aset{
            background:#f8fafc;
            padding:15px;
            border-radius:10px;
            margin-bottom:20px;
            border-left:4px solid #f97316;
        }
        .info-aset p{
            margin:6px 0;
            font-size:14px;
            color: #334155;
        }
        .back-btn {
            display: inline-block;
            margin-bottom: 15px;
            color: #475569;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }
        .back-btn:hover {
            color: #0f172a;
        }
    </style>
</head>

<body>

<div class="layout">

    <?php include 'sidebar.php'; ?>

    <div class="content">

        <a href="data-aset.php" class="back-btn">← Kembali ke Data Aset</a>

        <h1>⚠️ Laporkan Kerusakan Aset</h1>

        <div class="form-box">

            <div class="info-aset">
                <p><strong>Nama Aset:</strong> <?= htmlspecialchars($data['nama_aset']); ?></p>
                <p><strong>Kode Aset:</strong> <code><?= htmlspecialchars($data['kode_aset']); ?></code></p>
                <p><strong>Kategori:</strong> <?= htmlspecialchars($data['kategori']); ?></p>
                <p><strong>Lokasi saat ini:</strong> <?= htmlspecialchars($data['lokasi']); ?></p>
                <p><strong>Kondisi saat ini:</strong> <span style="font-weight: bold; color: #475569;"><?= htmlspecialchars($data['kondisi'] ?: 'Baik'); ?></span></p>
            </div>

            <form method="POST">

                <label style="display:block; margin-bottom:8px; font-weight:bold; font-size:14px; color:#475569;">
                    Deskripsi Kerusakan:
                </label>
                <textarea name="deskripsi_kerusakan" placeholder="Jelaskan detail kerusakan barang secara jelas (misal: layar pecah, tidak bisa menyala, bocor)..." rows="4" required></textarea>

                <button type="submit" name="lapor">Kirim Laporan Kerusakan</button>

            </form>

        </div>

    </div>

</div>

</body>
</html>
