<?php
session_start();
require "includes/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

// Function to get hourly chart data based on range
function getHourlyChartData($pdo, $range = 'today') {
    switch ($range) {
        case 'week':
            $query = "
                SELECT HOUR(created_at) AS hour_slot,
                    COUNT(*) AS total
                FROM attendance
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                GROUP BY HOUR(created_at)
                ORDER BY hour_slot
            ";
            break;
        case 'month':
            $query = "
                SELECT HOUR(created_at) AS hour_slot,
                    COUNT(*) AS total
                FROM attendance
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY HOUR(created_at)
                ORDER BY hour_slot
            ";
            break;
        case 'today':
        default:
            $query = "
                SELECT HOUR(created_at) AS hour_slot,
                    COUNT(*) AS total
                FROM attendance
                WHERE DATE(created_at) = CURDATE()
                GROUP BY HOUR(created_at)
                ORDER BY hour_slot
            ";
            break;
    }
    
    $stmt = $pdo->query($query);
    $hourlyData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hours = [];
    $counts = [];
    foreach ($hourlyData as $row) {
        $hours[] = (int)$row['hour_slot'];
        $counts[] = (int)$row['total'];
    }
    
    return ['hours' => $hours, 'counts' => $counts];
}

// Check if AJAX request
if (!empty($_GET['ajax']) && $_GET['ajax'] === 'chart') {
    header('Content-Type: application/json');
    $range = isset($_GET['range']) ? $_GET['range'] : 'today';
    $data = getHourlyChartData($pdo, $range);
    echo json_encode($data);
    exit;
}

// Total members
$stmt = $pdo->query("SELECT COUNT(*) FROM members");
$totalMembers = $stmt->fetchColumn();

// Today's attendance count (MySQL CURDATE() removes timezone ambiguity)
$stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE DATE(created_at) = CURDATE()");
$todayCount = $stmt->fetchColumn();

// Today's check-ins list
$stmt = $pdo->prepare(
    "SELECT m.name, a.created_at
     FROM attendance a
     JOIN members m ON a.member_id = m.id
     WHERE DATE(a.created_at) = CURDATE()
     ORDER BY a.created_at DESC"
);
$stmt->execute();
$attendanceList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Inactive members: those who HAVE attendance history but NO attendance in the last 7 days
// Root-cause-safe: requires at least one historical attendance row (EXISTS)
// and ensures no attendance in the last 7 days (NOT EXISTS with MySQL INTERVAL).
$sql = "SELECT m.* FROM members m
WHERE EXISTS (
    SELECT 1 FROM attendance a_all
    WHERE a_all.member_id = m.id
)
AND NOT EXISTS (
    SELECT 1 FROM attendance a_recent
    WHERE a_recent.member_id = m.id
      AND a_recent.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
)
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$inactiveMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get hourly data for initial render
$chartData = getHourlyChartData($pdo, 'today');
$hours = $chartData['hours'];
$counts = $chartData['counts'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="assets/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dash-body">
    <div class="dash-container">
        <!-- Header Section -->
        <div class="dash-header">
            <div class="dash-header-title">
                <h1>Admin Dashboard</h1>
                <p>Gym Attendance Overview</p>
            </div>
            <div class="dash-header-nav">
                <a href="logout.php" class="dash-logout-btn">Logout</a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="dash-stats">
            <div class="dash-stat-card">
                <p class="dash-stat-label">Total Members</p>
                <p class="dash-stat-value"><?php echo $totalMembers; ?></p>
            </div>
            <div class="dash-stat-card">
                <p class="dash-stat-label">Today's Attendance</p>
                <p class="dash-stat-value"><?php echo $todayCount; ?></p>
            </div>
        </div>

        <!-- Today's Check-Ins Section -->
        <h3 class="dash-section-header">Today's Check-Ins</h3>
        <div class="dash-table-container">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($attendanceList)): ?>
                        <?php foreach ($attendanceList as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo date("h:i A", strtotime($row["created_at"])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="dash-empty-state">No check-ins today</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

       

        <!-- Inactive Members Section -->
        <h3 class="dash-section-header">Inactive Members (No Check-ins in Last 7 Days)</h3>
        <div class="dash-table-container">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($inactiveMembers)): ?>
                        <?php foreach ($inactiveMembers as $member): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($member['name']); ?></td>
                            <td><?php echo htmlspecialchars($member['phone']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="dash-empty-state">No inactive members</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="dash-footer">
            <p>&copy; 2026 Gym Attendance System. All rights reserved.</p>
        </div>
    </div>

    <h3>Peak Hours Analytics</h3>
    <div style="margin-bottom: 20px;">
        <label for="chartRange" style="color: #ffffff; font-weight: bold; margin-right: 10px;">Range:</label>
        <select id="chartRange" style="padding: 8px 12px; background-color: #2a2a2a; color: #00ffc8; border: 1px solid #00ffc8; border-radius: 4px; font-size: 14px; cursor: pointer;">
            <option value="today">Today</option>
            <option value="week">Last 7 Days</option>
            <option value="month">Last 30 Days</option>
        </select>
    </div>

    <div class="dash-peak-stats-container">
        <div class="dash-peak-stat-card">
            <p class="dash-peak-stat-label">Peak Hour</p>
            <p class="dash-peak-stat-value" id="peakHourStat">—</p>
        </div>
        <div class="dash-peak-stat-card">
            <p class="dash-peak-stat-label">Total Check-ins</p>
            <p class="dash-peak-stat-value" id="totalCheckInsStat">—</p>
        </div>
        <div class="dash-peak-stat-card">
            <p class="dash-peak-stat-label">Average per Hour</p>
            <p class="dash-peak-stat-value" id="averagePerHourStat">—</p>
        </div>
    </div>

    <div class="dash-report-card">
        <h3 class="dash-report-title">Attendance Reports</h3>
        <div class="dash-report-controls">
            <select id="reportRange" class="dash-report-select">
                <option value="today">Today</option>
                <option value="week">Last 7 Days</option>
                <option value="month">Last 30 Days</option>
            </select>
            <a id="downloadBtn" href="export_attendance.php?range=today" class="dash-report-btn">
                <span class="dash-report-icon">📥</span> Download CSV
            </a>
        </div>
    </div>

    <script>
        document.getElementById('reportRange').addEventListener('change', function() {
            const url = 'export_attendance.php?range=' + encodeURIComponent(this.value);
            document.getElementById('downloadBtn').href = url;
        });
    </script>

    <div id="chartContainer" class="dash-peak-chart-wrapper">
        <canvas id="peakChart" height="260"></canvas>
    </div>

    <style>
        .dash-peak-stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .dash-peak-stat-card {
            background: linear-gradient(135deg, rgba(0, 255, 200, 0.1), rgba(0, 255, 150, 0.05));
            border: 1px solid rgba(0, 255, 200, 0.3);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
        }

        .dash-peak-stat-label {
            color: #ffffff;
            font-size: 12px;
            margin: 0 0 10px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.8;
        }

        .dash-peak-stat-value {
            color: #00ffc8;
            font-size: 24px;
            font-weight: bold;
            margin: 0;
        }

        .dash-peak-chart-wrapper {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .dash-peak-chart-wrapper.single-datapoint {
            max-width: 450px;
            margin: 0 auto;
        }
    </style>

    <script>
        let peakChart = null;
        let currentRange = 'today';

        function formatHour(hour) {
            const h = parseInt(hour);
            const meridiem = h >= 12 ? 'PM' : 'AM';
            const displayHour = h % 12 === 0 ? 12 : h % 12;
            return displayHour + ' ' + meridiem;
        }

        function createGradient(ctx) {
            const gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(0, 255, 200, 0.9)');
            gradient.addColorStop(1, 'rgba(0, 255, 150, 0.4)');
            return gradient;
        }

        function getPeakHour(hours, counts) {
            if (!counts || counts.length === 0) {
                return null;
            }
            const maxIndex = counts.indexOf(Math.max(...counts));
            return { hour: hours[maxIndex], count: counts[maxIndex] };
        }

        function updateStatCards(hours, counts, range) {
            const peakData = getPeakHour(hours, counts);
            const totalCheckins = counts.reduce((sum, val) => sum + val, 0);
            const averagePerHour = (totalCheckins / (hours.length || 1)).toFixed(1);

            const peakHourStat = document.getElementById('peakHourStat');
            const totalCheckinsStat = document.getElementById('totalCheckInsStat');
            const averagePerHourStat = document.getElementById('averagePerHourStat');

            if (!peakData) {
                peakHourStat.textContent = '—';
                totalCheckinsStat.textContent = '—';
                averagePerHourStat.textContent = '—';
            } else {
                const peakHourFormatted = formatHour(peakData.hour);
                peakHourStat.textContent = peakHourFormatted;
                totalCheckinsStat.textContent = totalCheckins;
                
                if (range === 'today') {
                    averagePerHourStat.textContent = '—';
                } else {
                    averagePerHourStat.textContent = averagePerHour;
                }
            }
        }

        function applyChartContainerLayout(counts) {
            const container = document.getElementById('chartContainer');
            if (counts && counts.length === 1) {
                container.classList.add('single-datapoint');
            } else {
                container.classList.remove('single-datapoint');
            }
        }

        function initChart(hours, counts) {
            const ctx = document.getElementById('peakChart').getContext('2d');
            const gradient = createGradient(ctx);

            if (peakChart) {
                peakChart.destroy();
            }

            peakChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: hours.map(h => formatHour(h)),
                    datasets: [{
                        label: 'Check-Ins',
                        data: counts,
                        backgroundColor: gradient,
                        borderColor: 'rgba(0, 255, 200, 1)',
                        borderWidth: 2,
                        borderRadius: 6,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    animation: {
                        duration: 700,
                        easing: 'easeOutQuart'
                    },
                    plugins: {
                        legend: {
                            display: counts.length > 1,
                            labels: {
                                color: "#ffffff",
                                font: { size: 13, weight: 'bold' }
                            }
                        }
                    },
                    scales: {
                        x: {
                            barPercentage: 0.65,
                            categoryPercentage: 0.75,
                            maxBarThickness: 85,
                            ticks: {
                                color: "#ffffff",
                                font: { size: 12 }
                            },
                            grid: {
                                color: "rgba(255, 255, 255, 0.03)",
                                drawBorder: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: "#ffffff",
                                font: { size: 12 },
                                stepSize: 1
                            },
                            grid: {
                                color: "rgba(255, 255, 255, 0.06)",
                                drawBorder: false
                            }
                        }
                    }
                }
            });

            updateStatCards(hours, counts, currentRange);
            applyChartContainerLayout(counts);
        }

        function fetchChartData(range) {
            currentRange = range;
            fetch('?ajax=chart&range=' + encodeURIComponent(range))
                .then(response => response.json())
                .then(data => {
                    peakChart.data.labels = data.hours.map(h => formatHour(h));
                    peakChart.data.datasets[0].data = data.counts;
                    peakChart.update();
                    updateStatCards(data.hours, data.counts, range);
                    applyChartContainerLayout(data.counts);
                })
                .catch(error => console.error('Error fetching chart data:', error));
        }

        document.addEventListener('DOMContentLoaded', function() {
            const hours = <?php echo json_encode($hours); ?>;
            const counts = <?php echo json_encode($counts); ?>;
            
            initChart(hours, counts);

            const rangeSelector = document.getElementById('chartRange');
            rangeSelector.addEventListener('change', function() {
                fetchChartData(this.value);
            });
        });
    </script>
</body>
</html>