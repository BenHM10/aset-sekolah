<?php
include 'config/auth.php';
require_login();
include 'config/koneksi.php';

$data = mysqli_query($conn, "SELECT * FROM aset ORDER BY id_aset DESC LIMIT 5");

// TOTAL
$total = mysqli_num_rows($conn->query("SELECT * FROM aset"));

// KATEGORI
$elektronik = mysqli_num_rows($conn->query("SELECT * FROM aset WHERE kategori='Elektronik'"));
$furniture = mysqli_num_rows($conn->query("SELECT * FROM aset WHERE kategori='Furniture'"));
$kendaraan = mysqli_num_rows($conn->query("SELECT * FROM aset WHERE kategori='Kendaraan'"));
$lainnya = mysqli_num_rows($conn->query("SELECT * FROM aset WHERE kategori NOT IN ('Elektronik','Furniture','Kendaraan')"));

// STATUS HITUNG
$result = mysqli_query($conn, "SELECT * FROM aset");

$baik = 0;
$perlu_diganti = 0;
$rusak = 0;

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

$total_harga_awal = 0;
$total_nilai_sekarang = 0;

$harga_baik = 0;
$harga_perlu_diganti = 0;
$harga_rusak = 0;
$nilai_sekarang_baik = 0;
$nilai_sekarang_perlu_diganti = 0;
$nilai_sekarang_rusak = 0;

while($row = mysqli_fetch_assoc($result)){
    $status = "Tidak valid";
    if(!empty($row['tanggal_input']) && ($row['masa_pakai'] !== '' && $row['masa_pakai'] !== null)){
        $status = cekStatus($row['tanggal_input'], $row['kategori']);
    }

    if (!empty($row['kondisi'])) {
        $status = $row['kondisi'];
    }

    // hitung harga & penyusutan untuk summary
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

    $total_harga_awal += $harga;
    $total_nilai_sekarang += $nilai_akhir;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Aset SMA</title>

    <link rel="stylesheet" href="assets/style.css">

    <!-- CHART JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>

    <style>
        .topbar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:20px;
        }

        .search-box input{
            padding:10px 14px;
            border-radius:12px;
            border:1px solid #ddd;
            width:250px;
        }

        .btn{
            padding:10px 14px;
            background:#0f172a;
            color:white;
            border-radius:10px;
            text-decoration:none;
            font-size:13px;
        }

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

        .chart-grid{
            display:grid;
            grid-template-columns: 1fr;
            gap:20px;
            margin-bottom:25px;
        }

        @media(min-width: 992px){
            .chart-grid{
                grid-template-columns: repeat(2, 1fr);
            }
            .chart-box.wide{
                grid-column: span 2;
            }
        }

        .chart-box{
            background:white;
            padding:20px;
            border-radius:18px;
            box-shadow:0 4px 12px rgba(0,0,0,0.06);
        }

        .chart-box canvas{
            max-height:350px;
        }

        .table-wrapper{
            background:white;
            padding:20px;
            border-radius:18px;
            box-shadow:0 4px 12px rgba(0,0,0,0.06);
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

        .baik{
            background:#dcfce7;
            color:#166534;
        }

        .perlu-diganti{
            background:#ffedd5;
            color:#c2410c;
        }

        .rusak{
            background:#fee2e2;
            color:#991b1b;
        }
    </style>
</head>

<body>

<div class="container">

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <div class="main">

        <!-- TOPBAR -->
        <div class="topbar">

            <div>
                <h1>Dashboard Aset</h1>
                <p style="color:#64748b">
                    Monitoring aset sekolah secara real-time
                </p>
            </div>

            <div style="display:flex;gap:10px;align-items:center">
                <?php if(($_SESSION['role'] ?? '') === 'admin' || ($_SESSION['role'] ?? '') === 'kepsek'): ?>
                <a href="tambah.php" class="btn">+ Tambah</a>
                <a href="export-laporan.php" class="btn">Export PDF</a>
                <a href="riwayat.php" class="btn">Riwayat</a>
                <?php endif; ?>
            </div>

        </div>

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

        <!-- GRAFIK -->
        <div class="chart-grid">

            <!-- BAR CHART -->
            <div class="chart-box wide">
                <h2 style="margin-bottom:20px;">Grafik Nilai Harga Kondisi Aset</h2>
                <canvas id="chartDashboard"></canvas>
            </div>

            <!-- PIE CHART KONDISI -->
            <div class="chart-box">
                <h2 style="margin-bottom:20px;">Kondisi Aset (Pie Chart)</h2>
                <canvas id="pieKondisi"></canvas>
            </div>

            <!-- PIE CHART KATEGORI -->
            <div class="chart-box">
                <h2 style="margin-bottom:20px;">Kategori Aset (Pie Chart)</h2>
                <canvas id="pieKategori"></canvas>
            </div>

        </div>

        <!-- TABLE -->
        <div class="table-wrapper">

            <h2 style="margin-bottom:15px">
                Data Aset Terbaru
            </h2>

             <table>

                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Harga Awal</th>
                    <th>Setelah Penyusutan</th>
                    <th>Status</th>
                </tr>

                <?php
                $no = 1;
                mysqli_data_seek($data, 0);

                while($row = mysqli_fetch_assoc($data)){

                    $status = "<span class='status' style='background:#e5e7eb;color:#111'>Tidak valid</span>";

                    if(!empty($row['tanggal_input']) && ($row['masa_pakai'] !== '' && $row['masa_pakai'] !== null)){

                        $st = cekStatus($row['tanggal_input'], $row['kategori']);

                        if(!empty($row['kondisi'])){
                            $st = $row['kondisi'];
                        }

                        if($st == "Rusak"){
                            $status = "<span class='status rusak'>Rusak</span>";
                        } elseif($st == "Perlu diganti"){
                            $status = "<span class='status perlu-diganti'>Perlu diganti</span>";
                        } else {
                            $status = "<span class='status baik'>Baik</span>";
                        }
                    }

                    // hitung harga & penyusutan untuk row tabel
                    $harga = isset($row['harga']) ? intval($row['harga']) : 0;
                    $masa_pakai = isset($row['masa_pakai']) ? intval($row['masa_pakai']) : 0;
                    $persen_penyusutan = getPersentasePenyusutan($row['kategori'], $row['nama_aset'], $row['deskripsi'], $row['merk']);
                    $persen_total = min(100, $persen_penyusutan * $masa_pakai);
                    $nilai_penyusutan = ($harga * $persen_total) / 100;
                    $nilai_akhir = $harga - $nilai_penyusutan;
                ?>

                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= $row['nama_aset']; ?></td>
                    <td><?= $row['kategori']; ?></td>
                    <td><?= $row['lokasi']; ?></td>
                    <td>Rp <?= number_format($harga, 0, ',', '.'); ?></td>
                    <td><strong>Rp <?= number_format($nilai_akhir, 0, ',', '.'); ?></strong></td>
                    <td><?= $status; ?></td>
                </tr>

                <?php } ?>

            </table>

        </div>

    </div>
</div>

<script>
// BAR CHART
const ctx = document.getElementById('chartDashboard');

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Aset Baik', 'Aset Perlu diganti', 'Aset Rusak'],
        datasets: [
            {
                label: 'Harga Awal',
                data: [<?= $harga_baik ?>, <?= $harga_perlu_diganti ?>, <?= $harga_rusak ?>],
                backgroundColor: '#3b82f6',
                borderRadius: 6
            },
            {
                label: 'Nilai Sekarang',
                data: [<?= $nilai_sekarang_baik ?>, <?= $nilai_sekarang_perlu_diganti ?>, <?= $nilai_sekarang_rusak ?>],
                backgroundColor: '#10b981',
                borderRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            datalabels: {
                display: false
            },
            legend: {
                display: true,
                position: 'top'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        if (context.parsed.y !== null) {
                            label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(context.parsed.y);
                        }
                        return label;
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value, index, values) {
                        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0, notation: 'compact' }).format(value);
                    }
                }
            }
        }
    }
});


// PIE CHART KONDISI
const pieKondisiCtx = document.getElementById('pieKondisi');

new Chart(pieKondisiCtx, {
    type: 'pie',
    plugins: [ChartDataLabels],
    data: {
        labels: [
            'Baik',
            'Perlu diganti',
            'Rusak'
        ],
        datasets: [{
            data: [
                <?= $baik ?>,
                <?= $perlu_diganti ?>,
                <?= $rusak ?>
            ],
            backgroundColor: [
                '#10b981', // Emerald Green (Vibrant)
                '#f97316', // Orange (Vibrant)
                '#ef4444'  // Red (Vibrant)
            ],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    font: {
                        size: 12,
                        family: 'Arial',
                        weight: '500'
                    },
                    color: '#334155',
                    padding: 15
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        if (label) {
                            label += ': ';
                        }
                        let value = context.parsed;
                        let sum = 0;
                        let dataArr = context.dataset.data;
                        dataArr.map(data => {
                            sum += Number(data);
                        });
                        let percentage = sum > 0 ? (value * 100 / sum).toFixed(1) + "%" : "0%";
                        label += value + " (" + percentage + ")";
                        return label;
                    }
                }
            },
            datalabels: {
                color: '#ffffff',
                font: {
                    weight: 'bold',
                    size: 13
                },
                formatter: (value, ctx) => {
                    let sum = 0;
                    let dataArr = ctx.chart.data.datasets[0].data;
                    dataArr.map(data => {
                        sum += Number(data);
                    });
                    if (sum === 0) return '';
                    let percentage = (value * 100 / sum).toFixed(1) + "%";
                    return value > 0 ? percentage : '';
                },
                textShadowColor: 'rgba(0, 0, 0, 0.4)',
                textShadowBlur: 4
            }
        }
    }
});


// PIE CHART KATEGORI
const pieKategoriCtx = document.getElementById('pieKategori');

new Chart(pieKategoriCtx, {
    type: 'pie',
    plugins: [ChartDataLabels],
    data: {
        labels: [
            'Elektronik',
            'Furniture',
            'Kendaraan',
            'Lainnya'
        ],
        datasets: [{
            data: [
                <?= $elektronik ?>,
                <?= $furniture ?>,
                <?= $kendaraan ?>,
                <?= $lainnya ?>
            ],
            backgroundColor: [
                '#3b82f6', // Ocean Blue
                '#f59e0b', // Amber Yellow
                '#06b6d4', // Teal/Cyan
                '#8b5cf6'  // Purple/Violet
            ],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    font: {
                        size: 12,
                        family: 'Arial',
                        weight: '500'
                    },
                    color: '#334155',
                    padding: 15
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        if (label) {
                            label += ': ';
                        }
                        let value = context.parsed;
                        let sum = 0;
                        let dataArr = context.dataset.data;
                        dataArr.map(data => {
                            sum += Number(data);
                        });
                        let percentage = sum > 0 ? (value * 100 / sum).toFixed(1) + "%" : "0%";
                        label += value + " (" + percentage + ")";
                        return label;
                    }
                }
            },
            datalabels: {
                color: '#ffffff',
                font: {
                    weight: 'bold',
                    size: 13
                },
                formatter: (value, ctx) => {
                    let sum = 0;
                    let dataArr = ctx.chart.data.datasets[0].data;
                    dataArr.map(data => {
                        sum += Number(data);
                    });
                    if (sum === 0) return '';
                    let percentage = (value * 100 / sum).toFixed(1) + "%";
                    return value > 0 ? percentage : '';
                },
                textShadowColor: 'rgba(0, 0, 0, 0.4)',
                textShadowBlur: 4
            }
        }
    }
});
</script>

</body>
</html>