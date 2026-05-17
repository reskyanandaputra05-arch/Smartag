<?php
// Set zona waktu ke Makassar
date_default_timezone_set('Asia/Makassar'); 

// Panggil file koneksi
include 'koneksi.php';

// ==========================================
// FITUR EXPORT KE EXCEL (Format CSV)
// ==========================================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    // Beri tahu browser bahwa ini adalah file CSV yang harus didownload
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Riwayat_Kelompok7_' . date('Y-m-d_H-i') . '.csv');
    
    // Buka output stream
    $output = fopen('php://output', 'w');
    
    // Tulis baris pertama (Header Kolom Excel)
    fputcsv($output, array('No', 'Waktu_WITA', 'Jarak_Permukaan_cm', 'Volume_Tangki_Persen', 'Kelembapan_Lahan_Persen'));
    
    // Tarik SEMUA data dari database khusus untuk di-export
    $query_export = mysqli_query($conn, "SELECT * FROM tb_riwayat ORDER BY id DESC");
    $no = 1;
    while ($row = mysqli_fetch_assoc($query_export)) {
        fputcsv($output, array(
            $no++,
            $row['waktu'],
            $row['jarak_cm'],
            $row['water_percent'],
            $row['soil_percent']
        ));
    }
    
    fclose($output);
    exit(); // Hentikan script di sini agar kode HTML di bawah tidak ikut masuk ke dalam file Excel
}

// ==========================================
// TAMPILAN WEB (Batas 500 data biar loading ringan)
// ==========================================
$query = mysqli_query($conn, "SELECT * FROM tb_riwayat ORDER BY id DESC LIMIT 500");
?>

<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Panggil style utama cyber theme -->
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <title>Riwayat | Kelompok 7 Hydro System</title>
    <style>
        /* CSS KHUSUS TABEL CYBER */
        .table-container { background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); overflow-x: auto; margin-bottom: 40px; }
        .cyber-table { width: 100%; border-collapse: collapse; text-align: left; }
        .cyber-table th { background: rgba(6, 182, 212, 0.05); color: var(--accent-cyan); padding: 18px 25px; font-family: 'Rajdhani', sans-serif; font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; border-bottom: 2px solid var(--accent-cyan); white-space: nowrap; }
        .cyber-table td { padding: 15px 25px; border-bottom: 1px solid var(--border-color); color: var(--text-main); font-size: 15px; font-weight: 500; }
        .cyber-table tbody tr { transition: background 0.2s ease; }
        .cyber-table tbody tr:hover { background: rgba(255, 255, 255, 0.03); }
        
        /* Badge Status */
        .badge { padding: 5px 10px; border-radius: 4px; font-size: 12px; font-weight: 800; font-family: 'Rajdhani', sans-serif; letter-spacing: 1px; }
        .badge-optimal { background: rgba(20, 184, 166, 0.15); color: var(--accent-teal); border: 1px solid rgba(20, 184, 166, 0.3); }
        .badge-kritis { background: rgba(244, 63, 94, 0.15); color: var(--accent-red); border: 1px solid rgba(244, 63, 94, 0.3); }
        
        /* Tombol Export Khusus */
        .btn-export { border-color: var(--accent-teal) !important; color: var(--accent-teal) !important; }
        .btn-export:hover { box-shadow: var(--glow-teal) !important; background: rgba(20, 184, 166, 0.1) !important; }
    </style>
</head>
<body>

    <!-- TOP NAVBAR -->
    <nav class="topbar">
        <div class="brand"><span class="brand-icon">⎈</span> KELOMPOK 7 <span style="font-size:14px; color:var(--text-muted); margin-left:10px;">// LOG DATA</span></div>
        <div class="nav-actions">
            <a href="?export=excel" class="btn-cyber btn-export" style="text-decoration: none;">📥 Export Excel</a>
            <a href="index.php" class="btn-cyber" style="text-decoration: none;">Kembali ke Dashboard</a>
            <button class="btn-cyber" id="theme-toggle">Light Mode</button>
        </div>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="container">
        <div class="fade-in">
            <h1 class="page-title">Database Riwayat Sensor</h1>
            <p class="page-subtitle">Perekaman log data otomatis dari ESP32 setiap 30 menit (Tabel web menampilkan 500 data terbaru, Export Excel akan mengunduh seluruh data).</p>
        </div>

        <div class="table-container fade-in d-1">
            <table class="cyber-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Waktu (WITA)</th>
                        <th>Jarak Permukaan (cm)</th>
                        <th>Volume Tangki (%)</th>
                        <th>Kelembapan Lahan (%)</th>
                        <th>Status Analisis</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($query) > 0) {
                        while ($row = mysqli_fetch_assoc($query)) { 
                            // Logika untuk Badge Status di Tabel
                            $water_status = ($row['water_percent'] > 20) ? "Aman" : "Kosong";
                            $soil_status = ($row['soil_percent'] >= 40) ? "Basah" : "Kering";
                            
                            if ($water_status == "Kosong" || $soil_status == "Kering") {
                                $badge_class = "badge-kritis";
                                $badge_text = "PERLU TINDAKAN";
                            } else {
                                $badge_class = "badge-optimal";
                                $badge_text = "SISTEM NORMAL";
                            }
                    ?>
                    <tr>
                        <td style="color: var(--text-muted); font-weight: bold;">#<?php echo $no++; ?></td>
                        <td><?php echo date('d M Y - H:i:s', strtotime($row['waktu'])); ?></td>
                        <td><span style="color: var(--accent-blue); font-weight: 600;"><?php echo $row['jarak_cm']; ?></span> cm</td>
                        <td><span style="color: var(--accent-cyan); font-weight: 600;"><?php echo $row['water_percent']; ?></span> %</td>
                        <td><span style="color: var(--accent-teal); font-weight: 600;"><?php echo $row['soil_percent']; ?></span> %</td>
                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $badge_text; ?></span></td>
                    </tr>
                    <?php 
                        } 
                    } else {
                    ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                            Belum ada data riwayat yang tersimpan di database. Sistem akan merekam data pertama dalam 30 menit.
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // DARK/LIGHT MODE TOGGLE
        const themeToggle = document.getElementById('theme-toggle');
        const currentTheme = localStorage.getItem('theme');
        if (currentTheme) {
            document.documentElement.setAttribute('data-theme', currentTheme);
            themeToggle.innerText = currentTheme === 'dark' ? 'Light Mode' : 'Cyber Mode';
        }

        themeToggle.addEventListener('click', () => {
            let current = document.documentElement.getAttribute('data-theme');
            let nextTheme = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', nextTheme);
            localStorage.setItem('theme', nextTheme);
            themeToggle.innerText = nextTheme === 'dark' ? 'Light Mode' : 'Cyber Mode';
        });
    </script>
</body>
</html>