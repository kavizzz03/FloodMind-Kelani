<?php
// analytics.php
date_default_timezone_set('Asia/Colombo');

// 1. Establish Database Connection Pool
$host = "127.0.0.1";
$user = "root"; 
$pass = ""; 
$dbname = "floodmind kelani";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("<div style='color:#ef4444; font-family:monospace; padding:20px;'>Database Connection Severed: " . $conn->connect_error . "</div>");
}

// 2. Fetch Master Stations Metadata Array
$stations = [];
$stationQuery = "SELECT id, name, latitude, longitude, minor_flood_m, major_flood_m, critical_flood_m FROM `stations` ORDER BY id ASC";
$stationResult = $conn->query($stationQuery);
if ($stationResult && $stationResult->num_rows > 0) {
    while($row = $stationResult->fetch_assoc()) {
        $stations[$row['id']] = $row;
    }
}

// 3. Process Live Data Payload & Predictions
foreach ($stations as $id => $station) {
    // Fetch absolute latest telemetry log entry per station node
    $latestLogQuery = "SELECT scaled_depth_meters, raw_sensor_cm, alert_status, temperature, humidity, rainfall, recorded_at 
                       FROM `water_level_logs` 
                       WHERE station_id = $id 
                       ORDER BY recorded_at DESC LIMIT 1";
    $logResult = $conn->query($latestLogQuery);
    if ($logResult && $logResult->num_rows > 0) {
        $stations[$id]['current'] = $logResult->fetch_assoc();
    } else {
        $stations[$id]['current'] = [
            'scaled_depth_meters' => 0.00,
            'alert_status' => 'No Data',
            'temperature' => null,
            'humidity' => null,
            'rainfall' => 0.00,
            'recorded_at' => 'N/A'
        ];
    }

    // Fetch chronological future predictive tracking sets (Up to 7 sequential days out)
    $predictQuery = "SELECT prediction_date, prediction_day, predicted_water_level, predicted_rainfall, flood_status, model_name, generated_at 
                     FROM `future_predictions` 
                     WHERE station_id = $id AND prediction_date >= CURDATE()
                     ORDER BY prediction_date ASC LIMIT 7";
    $predictResult = $conn->query($predictQuery);
    $stations[$id]['predictions'] = [];
    if ($predictResult && $predictResult->num_rows > 0) {
        while($pRow = $predictResult->fetch_assoc()) {
            $stations[$id]['predictions'][] = $pRow;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Predictive Hydrology Analytics — FloodMind Kelani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- ChartJS Framework Integration -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- ChartJS Annotation Plugin Integration (Handles horizontal threshold lines) -->
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@2.2.1/dist/chartjs-plugin-annotation.min.js"></script>
    <style>
        .glass-panel {
            background: rgba(10, 23, 47, 0.65);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .station-card {
            background: rgba(15, 32, 67, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.04);
        }
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track { background: #020617; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #06b6d4; }
    </style>
</head>
<body class="bg-[#030712] text-slate-100 min-h-screen font-sans antialiased overflow-x-hidden selection:bg-cyan-500 selection:text-slate-950">

    <!-- Ambient UI Radial Lighting Glow Overlays -->
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-slate-950/95 to-slate-950"></div>
        <div class="absolute top-[-10%] right-[-10%] w-[60vw] h-[60vh] bg-blue-500/5 rounded-full blur-[180px]"></div>
        <div class="absolute bottom-[-10%] left-[-10%] w-[60vw] h-[60vh] bg-cyan-500/5 rounded-full blur-[180px]"></div>
    </div>

    <div class="relative z-10 max-w-[1750px] mx-auto p-4 md:p-6 lg:p-8 space-y-6 lg:space-y-8">
        
        <!-- Header Controls Module -->
        <header class="glass-panel p-5 rounded-2xl flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-2xl">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-pulse"></span>
                    <h1 class="text-xl md:text-2xl font-black uppercase tracking-tight text-white">
                        Predictive Inundation Intelligence & Graphical Trends
                    </h1>
                </div>
                <p class="text-xs font-mono text-slate-400 mt-0.5">
                    Integrated Live Node Hydrographs // Live Sensors vs Predictive Analytical Trends
                </p>
            </div>
            <div class="flex items-center gap-3 w-full md:w-auto font-mono text-xs">
                <div class="bg-slate-950 border border-slate-800 px-4 py-2.5 rounded-xl text-slate-400 flex items-center gap-2 flex-1 md:flex-initial justify-center">
                    <span>Pipeline Status:</span>
                    <span class="text-cyan-400 font-bold">ONLINE</span>
                </div>
                <a href="dashboard.php" class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-slate-300 font-bold rounded-xl border border-slate-800 transition text-center flex-1 md:flex-initial">
                    ← Command Gate
                </a>
            </div>
        </header>

        <!-- Master Stations Data Array Grid Layout -->
        <main class="space-y-8">
            <?php foreach ($stations as $id => $station): 
                $curLevel = (float)$station['current']['scaled_depth_meters'];
                $minor = (float)$station['minor_flood_m'];
                $major = (float)$station['major_flood_m'];
                $critical = (float)$station['critical_flood_m'];
                
                // Color formatting mapping variables
                $statusColor = "text-emerald-400 border-emerald-500/20 bg-emerald-500/5";
                if ($curLevel >= $critical) $statusColor = "text-rose-400 border-rose-500/30 bg-rose-500/10 animate-pulse";
                elseif ($curLevel >= $major) $statusColor = "text-amber-400 border-amber-500/20 bg-amber-500/5";
                elseif ($curLevel >= $minor) $statusColor = "text-yellow-400 border-yellow-500/20 bg-yellow-500/5";

                // Map data arrays out into single line elements readable by JavaScript Chart engines
                $jsLabels = [];
                $jsWaterLevels = [];
                $jsRainfalls = [];

                // Push current status as baseline point index 0
                $jsLabels[] = "'Current'";
                $jsWaterLevels[] = $curLevel;
                $jsRainfalls[] = (float)$station['current']['rainfall'];

                foreach ($station['predictions'] as $predict) {
                    $jsLabels[] = "'Day +" . $predict['prediction_day'] . "'";
                    $jsWaterLevels[] = (float)$predict['predicted_water_level'];
                    $jsRainfalls[] = $predict['predicted_rainfall'] !== null ? (float)$predict['predicted_rainfall'] : 0;
                }
            ?>
                <!-- Individual Hydro-Station Section Block Container -->
                <section class="glass-panel p-4 md:p-6 rounded-2xl shadow-xl space-y-6">
                    
                    <!-- Station Profile Title Bar Row -->
                    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 border-b border-slate-800 pb-4">
                        <div>
                            <h2 class="text-base md:text-lg font-black tracking-tight text-white uppercase font-mono">
                                <span class="text-cyan-400">NODE_0<?= $id ?> //</span> <?= htmlspecialchars($station['name']) ?>
                            </h2>
                            <p class="text-[11px] font-mono text-slate-500 mt-0.5">
                                Grid Positioning Axis: Latitude <?= $station['latitude'] ?> &bull; Longitude <?= $station['longitude'] ?>
                            </p>
                        </div>
                        
                        <!-- Reference Safety Threshold Markers Display Row -->
                        <div class="flex flex-wrap items-center gap-2 font-mono text-[10px]">
                            <div class="bg-slate-950 px-3 py-2 rounded-xl border border-slate-900 text-slate-400">
                                Minor Flood Threshold: <span class="text-yellow-400 font-bold"><?= number_format($minor, 2) ?>m</span>
                            </div>
                            <div class="bg-slate-950 px-3 py-2 rounded-xl border border-slate-900 text-slate-400">
                                Major Flood Threshold: <span class="text-amber-400 font-bold"><?= number_format($major, 2) ?>m</span>
                            </div>
                            <div class="bg-slate-950 px-3 py-2 rounded-xl border border-slate-900 text-slate-400">
                                Critical Limit Threshold: <span class="text-rose-400 font-bold"><?= number_format($critical, 2) ?>m</span>
                            </div>
                        </div>
                    </div>

                    <!-- Top Row: Split Layout - Left Control Card, Right Line Trend Chart Graph -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        <!-- Left Sub-Card Field Summary Data Points -->
                        <div class="station-card p-4 rounded-xl flex flex-col justify-between space-y-4">
                            <div class="space-y-3">
                                <div class="flex justify-between items-center font-mono text-[10px]">
                                    <span class="font-bold uppercase tracking-wider text-slate-400">Telemetry Baseline</span>
                                    <span class="px-2 py-0.5 rounded border uppercase text-[9px] <?= $statusColor ?>">
                                        <?= htmlspecialchars($station['current']['alert_status']) ?>
                                    </span>
                                </div>
                                <div class="text-3xl md:text-4xl font-black font-mono tracking-tight text-white">
                                    <?= number_format($curLevel, 2) ?><span class="text-xs font-normal text-slate-500 ml-1">Meters</span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-mono">Raw Ultrasonic Node Depth: <?= number_format($station['current']['raw_sensor_cm'], 1) ?> cm</p>
                            </div>

                            <div class="grid grid-cols-2 gap-2 font-mono text-xs pt-2 border-t border-slate-800/80">
                                <div class="bg-slate-950/50 p-2 rounded-lg">
                                    <span class="text-[9px] text-slate-500 block uppercase">Precipitation Log</span>
                                    <span class="text-blue-400 font-bold"><?= number_format((float)$station['current']['rainfall'], 2) ?> mm</span>
                                </div>
                                <div class="bg-slate-950/50 p-2 rounded-lg">
                                    <span class="text-[9px] text-slate-500 block uppercase">Atmospheric Heat</span>
                                    <span class="text-emerald-400 font-bold"><?= $station['current']['temperature'] ?? '--' ?>°C</span>
                                </div>
                            </div>

                            <div class="text-[9px] font-mono text-slate-600 uppercase pt-1">
                                Core Synchronized: <?= $station['current']['recorded_at'] ?>
                            </div>
                        </div>

                        <!-- Right Sub-Card Space: Hydrological Line Chart Component Canvas Wrapper -->
                        <div class="lg:col-span-2 bg-slate-950/40 p-4 rounded-xl border border-slate-900/80 h-[260px] lg:h-auto relative">
                            <canvas id="chart_node_<?= $id ?>"></canvas>
                        </div>
                    </div>

                    <!-- Bottom Row Component: Day by Day Analytics Spreadsheet View -->
                    <div class="w-full overflow-x-auto rounded-xl border border-slate-800/60 bg-slate-950/10">
                        <table class="w-full text-left font-mono text-xs border-collapse min-w-[750px]">
                            <thead>
                                <tr class="bg-slate-950/80 text-slate-400 text-[10px] uppercase tracking-wider border-b border-slate-800">
                                    <th class="py-3 px-4">Timeline Phase</th>
                                    <th class="py-3 px-4">Date Stamp</th>
                                    <th class="py-3 px-4">Predicted Level Height</th>
                                    <th class="py-3 px-4">Predicted Rainfall Sum</th>
                                    <th class="py-3 px-4">Algorithmic Risk Assessment Flag</th>
                                    <th class="py-3 px-4">Deployed Model</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900">
                                <?php if (!empty($station['predictions'])): 
                                    foreach ($station['predictions'] as $predict): 
                                        $predLevel = (float)$predict['predicted_water_level'];
                                        
                                        $rowHighlight = "text-slate-300";
                                        $levelColor = "text-white font-bold";
                                        $badgeStyle = "bg-slate-900 border-slate-800 text-slate-500";
                                        
                                        if ($predLevel >= $critical) {
                                            $rowHighlight = "bg-rose-950/5 text-rose-200";
                                            $levelColor = "text-rose-400 font-black";
                                            $badgeStyle = "bg-rose-500/20 border-rose-500/30 text-rose-400";
                                        } elseif ($predLevel >= $major) {
                                            $rowHighlight = "bg-amber-950/5 text-amber-200";
                                            $levelColor = "text-amber-400 font-bold";
                                            $badgeStyle = "bg-amber-500/20 border-amber-500/30 text-amber-400";
                                        } elseif ($predLevel >= $minor) {
                                            $rowHighlight = "bg-yellow-950/5 text-yellow-200";
                                            $levelColor = "text-yellow-400 font-bold";
                                            $badgeStyle = "bg-yellow-500/20 border-yellow-500/30 text-yellow-400";
                                        }
                                ?>
                                    <tr class="hover:bg-slate-900/40 transition-colors <?= $rowHighlight ?>">
                                        <td class="py-3 px-4 font-bold text-cyan-400">Day +<?= htmlspecialchars($predict['prediction_day']) ?></td>
                                        <td class="py-3 px-4 text-slate-400"><?= htmlspecialchars($predict['prediction_date']) ?></td>
                                        <td class="py-3 px-4 <?= $levelColor ?> text-sm">
                                            <?= number_format($predLevel, 2) ?>m
                                            <?php 
                                            $delta = $predLevel - $curLevel;
                                            if($delta > 0.05): ?>
                                                <span class="text-[10px] text-rose-400 font-normal ml-1">▲ (+<?= number_format($delta,2) ?>)</span>
                                            <?php elseif($delta < -0.05): ?>
                                                <span class="text-[10px] text-emerald-400 font-normal ml-1">▼ (<?= number_format($delta,2) ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-blue-400">
                                            <?= $predict['predicted_rainfall'] !== null ? number_format((float)$predict['predicted_rainfall'], 2) . " mm" : "0.00 mm" ?>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded border <?= $badgeStyle ?>">
                                                <?= htmlspecialchars($predict['flood_status'] ?? 'Safe Buffer') ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-[11px] text-slate-500"><?= htmlspecialchars($predict['model_name']) ?></td>
                                    </tr>
                                <?php endforeach; 
                                else: ?>
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-slate-600 text-xs uppercase tracking-wider">No predictive timelines found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Script Injection To Build Charts Individually Inline -->
                <script>
                    (function() {
                        const ctx = document.getElementById('chart_node_<?= $id ?>').getContext('2d');
                        new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: [<?= implode(',', $jsLabels) ?>],
                                datasets: [
                                    {
                                        label: 'Water Height (m)',
                                        data: [<?= implode(',', $jsWaterLevels) ?>],
                                        borderColor: '#06b6d4',
                                        backgroundColor: 'rgba(6, 182, 212, 0.05)',
                                        borderWidth: 2.5,
                                        tension: 0.35,
                                        pointBackgroundColor: '#06b6d4',
                                        yAxisID: 'y',
                                        zIndex: 10
                                    },
                                    {
                                        label: 'Expected Rain (mm)',
                                        data: [<?= implode(',', $jsRainfalls) ?>],
                                        borderColor: '#3b82f6',
                                        backgroundColor: 'rgba(59, 130, 246, 0.05)',
                                        borderWidth: 1.5,
                                        borderDash: [4, 4],
                                        tension: 0.2,
                                        pointBackgroundColor: '#3b82f6',
                                        yAxisID: 'yRain',
                                        zIndex: 5
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    x: {
                                        grid: { color: 'rgba(255, 255, 255, 0.02)' },
                                        ticks: { color: '#64748b', font: { family: 'monospace', size: 10 } }
                                    },
                                    y: {
                                        type: 'linear',
                                        display: true,
                                        position: 'left',
                                        grid: { color: 'rgba(255, 255, 255, 0.03)' },
                                        ticks: { color: '#94a3b8', font: { family: 'monospace', size: 10 } },
                                        title: { display: true, text: 'Water Level (m)', color: '#64748b', font: { family: 'monospace', size: 9 } }
                                    },
                                    yRain: {
                                        type: 'linear',
                                        display: true,
                                        position: 'right',
                                        grid: { drawOnChartArea: false },
                                        ticks: { color: '#3b82f6', font: { family: 'monospace', size: 10 } },
                                        title: { display: true, text: 'Rainfall (mm)', color: '#3b82f6', font: { family: 'monospace', size: 9 } }
                                    }
                                },
                                plugins: {
                                    legend: {
                                        position: 'top',
                                        labels: { color: '#94a3b8', font: { family: 'monospace', size: 10 }, boxWidth: 12 }
                                    },
                                    // 🚀 Injected Annotation Boundaries Map
                                    annotation: {
                                        annotations: {
                                            minorLine: {
                                                type: 'line',
                                                yMin: <?= $minor ?>,
                                                yMax: <?= $minor ?>,
                                                borderColor: 'rgba(234, 179, 8, 0.5)',
                                                borderWidth: 1.5,
                                                borderDash: [6, 6],
                                                label: {
                                                    display: true,
                                                    content: 'Minor Flood: <?= $minor ?>m',
                                                    position: 'start',
                                                    backgroundColor: 'rgba(234, 179, 8, 0.8)',
                                                    color: '#030712',
                                                    font: { size: 9, family: 'monospace', weight: 'bold' }
                                                }
                                            },
                                            majorLine: {
                                                type: 'line',
                                                yMin: <?= $major ?>,
                                                yMax: <?= $major ?>,
                                                borderColor: 'rgba(245, 158, 11, 0.6)',
                                                borderWidth: 1.5,
                                                borderDash: [6, 6],
                                                label: {
                                                    display: true,
                                                    content: 'Major Flood: <?= $major ?>m',
                                                    position: 'start',
                                                    backgroundColor: 'rgba(245, 158, 11, 0.8)',
                                                    color: '#030712',
                                                    font: { size: 9, family: 'monospace', weight: 'bold' }
                                                }
                                            },
                                            criticalLine: {
                                                type: 'line',
                                                yMin: <?= $critical ?>,
                                                yMax: <?= $critical ?>,
                                                borderColor: 'rgba(239, 68, 68, 0.7)',
                                                borderWidth: 2,
                                                label: {
                                                    display: true,
                                                    content: 'CRITICAL LIMIT: <?= $critical ?>m',
                                                    position: 'end',
                                                    backgroundColor: 'rgba(239, 68, 68, 0.9)',
                                                    color: '#ffffff',
                                                    font: { size: 9, family: 'monospace', weight: 'bold' }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    })();
                </script>
            <?php endforeach; ?>
        </main>

        <footer class="glass-panel p-4 rounded-xl text-center font-mono text-[11px] text-slate-500">
            <p>Kelani Basin Core Data Systems Pipeline Engine &bull; Developed by Vexel IT by Kavizz</p>
        </footer>
    </div>
</body>
</html>