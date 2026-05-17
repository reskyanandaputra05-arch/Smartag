<?php
date_default_timezone_set('Asia/Makassar'); 
include 'koneksi.php';

// 1. AMBIL DATA REALTIME TERAKHIR
$jarak = 0; $water = 0; $soil = 0;
$query_latest = mysqli_query($conn, "SELECT * FROM tb_monitoring WHERE nama_node='NODE_TANGKI_2' LIMIT 1");
if (mysqli_num_rows($query_latest) > 0) {
    $latest = mysqli_fetch_assoc($query_latest);
    $jarak = $latest['jarak_cm'];
    $water = $latest['water_percent'];
    $soil = $latest['soil_percent'];
}

// 2. MODUL AI: LOGIKA TANGKI & IRIGASI
$ai_status = ""; $ai_message = ""; $ai_color = "var(--accent-cyan)";
if ($water <= 20 && $soil < 40) {
    $ai_status = "SYSTEM CRITICAL: TANGKI KOSONG & LAHAN KERING"; 
    $ai_color = "var(--accent-red)";
    $ai_message = "Darurat! Tanah membutuhkan penyiraman, tetapi volume air di tangki tidak mencukupi (Jarak sensor: {$jarak}cm). Segera isi ulang tangki utama!";
} else if ($water > 20 && $soil < 40) {
    $ai_status = "ACTION REQUIRED: IRIGASI AKTIF";
    $ai_color = "var(--accent-cyan)";
    $ai_message = "Kondisi tanah mengering. Kapasitas air tangki aman ({$water}%). Sistem siap atau sedang melakukan proses penyiraman otomatis.";
} else if ($water <= 20 && $soil >= 40) {
    $ai_status = "WARNING: REFILL TANGKI";
    $ai_color = "var(--accent-teal)";
    $ai_message = "Kondisi kelembapan lahan sangat optimal, namun stok air di tangki utama menipis. Lakukan pengisian tangki sebelum siklus irigasi berikutnya.";
} else {
    $ai_status = "SYSTEM OPTIMAL: STANDBY MODE";
    $ai_color = "var(--accent-blue)";
    $ai_message = "Semua parameter dalam kondisi sempurna. Ketersediaan air tangki melimpah dan kelembapan lahan terjaga baik. Tidak ada tindakan diperlukan.";
}

// 3. LOGIKA GRAFIK HARIAN (Tiap 2 Jam)
$current_hour = (int)date('H');
$label_waktu = ['00:00', '02:00', '04:00', '06:00', '08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00', '22:00'];
$g_jarak = []; $g_water = []; $g_soil = [];

foreach ($label_waktu as $idx => $jam_teks) {
    $jam_awal = $idx * 2; $jam_akhir = $jam_awal + 1;
    if ($jam_awal <= $current_hour) {
        $query_blok = mysqli_query($conn, "SELECT AVG(jarak_cm) as j, AVG(water_percent) as w, AVG(soil_percent) as s FROM tb_riwayat WHERE nama_node='NODE_TANGKI_2' AND DATE(waktu) = CURDATE() AND HOUR(waktu) BETWEEN $jam_awal AND $jam_akhir");
        $res = mysqli_fetch_assoc($query_blok);
        $g_jarak[] = ($res['j'] !== null) ? round($res['j'], 1) : null;
        $g_water[] = ($res['w'] !== null) ? round($res['w'], 0) : null;
        $g_soil[]  = ($res['s'] !== null) ? round($res['s'], 0) : null;
    } else {
        $g_jarak[] = null; $g_water[] = null; $g_soil[] = null;
    }
}
?>

<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <title>Kelompok 7 | Hydro System</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- TOP NAVBAR -->
    <nav class="topbar">
        <div class="brand"><span class="brand-icon">⎈</span> KELOMPOK 7 <span style="font-size:14px; color:var(--text-muted); margin-left:10px;">// HYDRO-SYS</span></div>
        <div class="nav-actions">
            <span class="status-badge">● DATA SYNCING</span>
            <!-- TOMBOL MENU BARU -->
            <a href="riwayat.php" class="btn-cyber" style="text-decoration: none; border-color: var(--accent-teal); color: var(--accent-teal);">Lihat Riwayat</a>
            <button class="btn-cyber" id="theme-toggle">Light Mode</button>
        </div>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="container">
        <div class="fade-in">
            <h1 class="page-title">Monitoring Tangki & Irigasi</h1>
            <p class="page-subtitle">Sistem pemantauan volume air dan kelembapan lahan secara realtime.</p>
        </div>

        <!-- SENSOR GRID (3 KOLOM) -->
        <div class="sensor-grid">
            
            <!-- WATER LEVEL -->
            <div class="sensor-card card-water fade-in d-1">
                <div class="card-header">
                    <div class="card-title">Kapasitas Air Tangki</div>
                    <div class="card-icon">🌊</div>
                </div>
                <div>
                    <div class="card-value" id="val-water"><?php echo $water; ?><span class="card-unit">%</span></div>
                    <div class="progress-bg"><div class="progress-fill" id="bar-water" style="width: <?php echo $water; ?>%; background: var(--accent-cyan);"></div></div>
                </div>
                <div class="card-footer">
                    <span>Sensor: Float / Analog Level</span>
                    <span id="stat-water" style="color: <?php echo ($water > 20) ? 'var(--accent-cyan)' : 'var(--accent-red)'; ?>; font-weight:bold;"><?php echo ($water > 20) ? 'AMAN' : 'KRITIS'; ?></span>
                </div>
            </div>

            <!-- JARAK ULTRASONIC -->
            <div class="sensor-card card-jarak fade-in d-2">
                <div class="card-header">
                    <div class="card-title">Jarak Permukaan (Depth)</div>
                    <div class="card-icon">📏</div>
                </div>
                <div>
                    <div class="card-value" id="val-jarak"><?php echo $jarak; ?><span class="card-unit"> cm</span></div>
                    <div style="height: 18px;"></div> <!-- Spacer -->
                </div>
                <div class="card-footer">
                    <span>Sensor: HC-SR04 Ultrasonic</span>
                    <span>Pin: TRIG(5), ECHO(18)</span>
                </div>
            </div>

            <!-- SOIL MOISTURE -->
            <div class="sensor-card card-soil fade-in d-3">
                <div class="card-header">
                    <div class="card-title">Kelembapan Lahan</div>
                    <div class="card-icon">🌱</div>
                </div>
                <div>
                    <div class="card-value" id="val-soil"><?php echo $soil; ?><span class="card-unit">%</span></div>
                    <div class="progress-bg"><div class="progress-fill" id="bar-soil" style="width: <?php echo $soil; ?>%; background: var(--accent-teal);"></div></div>
                </div>
                <div class="card-footer">
                    <span>Sensor: Capacitive Soil</span>
                    <span id="stat-soil" style="color: <?php echo ($soil >= 40) ? 'var(--accent-teal)' : 'var(--accent-red)'; ?>; font-weight:bold;"><?php echo ($soil >= 40) ? 'OPTIMAL' : 'KERING'; ?></span>
                </div>
            </div>
        </div>

        <!-- AI DIAGNOSTIC PANEL -->
        <div class="ai-panel fade-in d-3" style="border-color: <?php echo $ai_color; ?>; box-shadow: 0 0 20px <?php echo str_replace('var(', 'rgba(', str_replace(')', ', 0.2)', $ai_color)); ?>;">
            <div class="ai-icon" style="color: <?php echo $ai_color; ?>; border-color: <?php echo $ai_color; ?>;">⚡</div>
            <div class="ai-content">
                <h3 id="ai-title" style="color: <?php echo $ai_color; ?>;"><?php echo $ai_status; ?></h3>
                <p id="ai-desc"><?php echo $ai_message; ?></p>
            </div>
        </div>

        <!-- CHARTS GRID (3 KOLOM) -->
        <div class="charts-grid fade-in d-3">
            <div class="chart-box">
                <div class="chart-title">Grafik Air Tangki (%)</div>
                <div style="height: 200px;"><canvas id="chartWater"></canvas></div>
            </div>
            <div class="chart-box">
                <div class="chart-title">Grafik Depth Jarak (cm)</div>
                <div style="height: 200px;"><canvas id="chartJarak"></canvas></div>
            </div>
            <div class="chart-box">
                <div class="chart-title">Grafik Tanah (%)</div>
                <div style="height: 200px;"><canvas id="chartSoil"></canvas></div>
            </div>
        </div>
    </div>

    <script>
        // DARK/LIGHT MODE TOGGLE
        const themeToggle = document.getElementById('theme-toggle');
        
        // Cek LocalStorage untuk tema terakhir
        const currentTheme = localStorage.getItem('theme');
        if (currentTheme) {
            document.documentElement.setAttribute('data-theme', currentTheme);
            themeToggle.innerText = currentTheme === 'dark' ? 'Light Mode' : 'Cyber Mode';
        }

        themeToggle.addEventListener('click', () => {
            let current = document.documentElement.getAttribute('data-theme');
            let nextTheme = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', nextTheme);
            localStorage.setItem('theme', nextTheme); // Simpan pilihan tema
            themeToggle.innerText = nextTheme === 'dark' ? 'Light Mode' : 'Cyber Mode';
            updateChartConfig();
        });

        // AJAX REALTIME DATA UPDATE
        setInterval(() => {
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    let doc = new DOMParser().parseFromString(html, 'text/html');
                    
                    // Update Angka
                    ['val-water', 'val-jarak', 'val-soil', 'stat-water', 'stat-soil', 'ai-title', 'ai-desc'].forEach(id => {
                        if(document.getElementById(id) && doc.getElementById(id)) {
                            document.getElementById(id).innerHTML = doc.getElementById(id).innerHTML;
                            if(id === 'stat-water' || id === 'stat-soil' || id === 'ai-title') {
                                document.getElementById(id).style.color = doc.getElementById(id).style.color;
                            }
                        }
                    });

                    // Update Progress Bar
                    ['bar-water', 'bar-soil'].forEach(id => {
                        if(document.getElementById(id) && doc.getElementById(id)) {
                            document.getElementById(id).style.width = doc.getElementById(id).style.width;
                        }
                    });

                    // Update Border Color AI Banner
                    const aiPanel = document.querySelector('.ai-panel');
                    const newAiPanel = doc.querySelector('.ai-panel');
                    if(aiPanel && newAiPanel) {
                        aiPanel.style.borderColor = newAiPanel.style.borderColor;
                        aiPanel.style.boxShadow = newAiPanel.style.boxShadow;
                        document.querySelector('.ai-icon').style.color = doc.querySelector('.ai-icon').style.color;
                        document.querySelector('.ai-icon').style.borderColor = doc.querySelector('.ai-icon').style.borderColor;
                    }
                });
        }, 1000);

        // CHART.JS RENDERER
        const labels = <?php echo json_encode($label_waktu); ?>;
        let charts = [];

        function renderChart(ctxId, data, color) {
            let chart = new Chart(document.getElementById(ctxId).getContext('2d'), {
                type: 'line',
                data: { labels: labels, datasets: [{ data: data, borderColor: color, backgroundColor: color + '20', borderWidth: 2, fill: true, tension: 0.1, pointBackgroundColor: color, pointRadius: 3 }] },
                options: { 
                    responsive: true, maintainAspectRatio: false, 
                    plugins: { legend: { display: false } },
                    scales: { 
                        x: { grid: { display: false }, ticks: { color: '#94a3b8', font: {family: 'Inter'} } }, 
                        y: { grid: { color: '#334155', borderDash: [5, 5] }, ticks: { color: '#94a3b8', font: {family: 'Inter'} }, beginAtZero: true } 
                    }
                }
            });
            charts.push(chart);
        }

        renderChart('chartWater', <?php echo json_encode($g_water); ?>, '#06b6d4');
        renderChart('chartJarak', <?php echo json_encode($g_jarak); ?>, '#3b82f6');
        renderChart('chartSoil', <?php echo json_encode($g_soil); ?>, '#14b8a6');

        function updateChartConfig() {
            let isLight = document.documentElement.getAttribute('data-theme') === 'light';
            let gridColor = isLight ? '#cbd5e1' : '#334155';
            let textColor = isLight ? '#64748b' : '#94a3b8';
            
            charts.forEach(c => {
                c.options.scales.x.ticks.color = textColor;
                c.options.scales.y.ticks.color = textColor;
                c.options.scales.y.grid.color = gridColor;
                c.update();
            });
        }
    </script>
</body>
</html>