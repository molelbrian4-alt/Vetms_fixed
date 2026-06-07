<?php
// ============================================================
// dashboard.php — Stats Overview + Chart.js Charts
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

requireLogin(); // Must be authenticated

$db = getDB();

// ── Verify session user still exists in DB ────────────────
$checkUser = $db->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
$checkUser->execute([(int)$_SESSION['user_id']]);
if (!$checkUser->fetch()) {
    session_destroy();
    header('Location: login.php?reason=session_expired');
    exit;
}

// ── Aggregate stats ───────────────────────────────────────
$statsStmt = $db->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending')   AS pending,
        SUM(status = 'finished')  AS finished,
        SUM(status = 'cancelled') AS cancelled
     FROM appointments"
);
$stats = $statsStmt->fetch();

// ── Monthly appointments (current year) ──────────────────
$year  = date('Y');
$monthlyStmt = $db->prepare(
    "SELECT MONTH(appt_date) AS month, COUNT(*) AS total
     FROM appointments
     WHERE YEAR(appt_date) = ?
     GROUP BY MONTH(appt_date)
     ORDER BY month"
);
$monthlyStmt->execute([$year]);
$monthlyRows = $monthlyStmt->fetchAll();

// Build full 12-month array (0 for months with no data)
$monthlyData = array_fill(1, 12, 0);
foreach ($monthlyRows as $row) {
    $monthlyData[(int)$row['month']] = (int)$row['total'];
}
$monthlyLabels = ['Jan','Feb','Mar','Apr','May','Jun',
                  'Jul','Aug','Sep','Oct','Nov','Dec'];

// ── Weekly appointments (last 8 weeks, Mon–Sun) ───────────
$weeklyStmt = $db->query(
    "SELECT
        YEARWEEK(appt_date, 1) AS yw,
        MIN(appt_date) AS week_start,
        COUNT(*) AS total
     FROM appointments
     WHERE appt_date >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
     GROUP BY yw
     ORDER BY yw"
);
$weeklyRows   = $weeklyStmt->fetchAll();
$weeklyLabels = [];
$weeklyData   = [];
foreach ($weeklyRows as $row) {
    $weeklyLabels[] = 'Wk of ' . date('M j', strtotime($row['week_start']));
    $weeklyData[]   = (int)$row['total'];
}

// ── Yearly appointments (last 5 years) ────────────────────
$yearlyStmt = $db->query(
    "SELECT YEAR(appt_date) AS yr, COUNT(*) AS total
     FROM appointments
     GROUP BY yr
     ORDER BY yr"
);
$yearlyRows   = $yearlyStmt->fetchAll();
$yearlyLabels = array_column($yearlyRows, 'yr');
$yearlyData   = array_map('intval', array_column($yearlyRows, 'total'));

// ── Recent 5 appointments ─────────────────────────────────
$recentStmt = $db->query(
    "SELECT a.patient_name, a.appt_date, a.status, u.full_name AS staff
     FROM appointments a
     JOIN users u ON u.id = a.created_by
     ORDER BY a.created_at DESC
     LIMIT 5"
);
$recentAppts = $recentStmt->fetchAll();

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</h2>
    <a href="appointments.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>New Appointment
    </a>
</div>

<!-- ── Stat Cards ─────────────────────────────────────────── -->
<div class="row g-3 mb-4">

    <!-- Total -->
    <div class="col-6 col-lg-3">
        <div class="card stat-card stat-total h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-value text-primary"><?= $stats['total'] ?></div>
                    <div class="stat-label">Total Appointments</div>
                </div>
                <i class="bi bi-calendar3 stat-icon text-primary"></i>
            </div>
        </div>
    </div>

    <!-- Pending -->
    <div class="col-6 col-lg-3">
        <div class="card stat-card stat-pending h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-value text-warning"><?= $stats['pending'] ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <i class="bi bi-clock-history stat-icon text-warning"></i>
            </div>
        </div>
    </div>

    <!-- Finished -->
    <div class="col-6 col-lg-3">
        <div class="card stat-card stat-finished h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-value text-success"><?= $stats['finished'] ?></div>
                    <div class="stat-label">Finished</div>
                </div>
                <i class="bi bi-check-circle stat-icon text-success"></i>
            </div>
        </div>
    </div>

    <!-- Cancelled -->
    <div class="col-6 col-lg-3">
        <div class="card stat-card stat-cancelled h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-value text-danger"><?= $stats['cancelled'] ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
                <i class="bi bi-x-circle stat-icon text-danger"></i>
            </div>
        </div>
    </div>
</div>

<!-- ── Charts ─────────────────────────────────────────────── -->
<div class="row g-4 mb-4">

    <!-- Monthly Bar Chart -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-bar-chart-line me-1 text-primary"></i>
                    Monthly Appointments (<?= $year ?>)
                </span>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Doughnut Chart -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-pie-chart me-1 text-primary"></i>Status Breakdown
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div class="chart-container" style="height:240px;width:240px">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Weekly Line Chart -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-graph-up me-1 text-primary"></i>Weekly Trend (Last 8 Weeks)
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="weeklyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Yearly Bar Chart -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-calendar-range me-1 text-primary"></i>Yearly Overview
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="yearlyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Recent Appointments Table ──────────────────────────── -->
<div class="card">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between">
        <span><i class="bi bi-clock me-1 text-primary"></i>Recent Appointments</span>
        <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Patient</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Added By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentAppts)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">No appointments found.</td></tr>
                    <?php else: ?>
                    <?php foreach ($recentAppts as $appt): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($appt['patient_name']) ?></td>
                        <td><?= date('M j, Y', strtotime($appt['appt_date'])) ?></td>
                        <td>
                            <span class="badge badge-<?= $appt['status'] ?> px-2 py-1">
                                <?= ucfirst($appt['status']) ?>
                            </span>
                        </td>
                        <td class="text-muted"><?= htmlspecialchars($appt['staff']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Pass PHP data to JavaScript via json_encode
$monthlyDataJson = json_encode(array_values($monthlyData));
$weeklyLabelsJson = json_encode($weeklyLabels);
$weeklyDataJson   = json_encode($weeklyData);
$yearlyLabelsJson = json_encode($yearlyLabels);
$yearlyDataJson   = json_encode($yearlyData);
$pending   = (int)$stats['pending'];
$finished  = (int)$stats['finished'];
$cancelled = (int)$stats['cancelled'];

$extraJs = <<<JS
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
// ── Shared chart defaults ───────────────────────────────
Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
Chart.defaults.font.size   = 12;

// ── Monthly Bar Chart ───────────────────────────────────
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: {$monthlyLabelsJson},
        datasets: [{
            label: 'Appointments',
            data: {$monthlyDataJson},
            backgroundColor: 'rgba(13,110,253,0.75)',
            borderColor:     '#0d6efd',
            borderWidth: 1,
            borderRadius: 4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// ── Status Doughnut ─────────────────────────────────────
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Finished', 'Cancelled'],
        datasets: [{
            data: [{$pending}, {$finished}, {$cancelled}],
            backgroundColor: ['#ffc107','#198754','#dc3545'],
            borderWidth: 2,
            borderColor: '#fff',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: {
            legend: { position: 'bottom', labels: { padding: 15 } }
        }
    }
});

// ── Weekly Line Chart ───────────────────────────────────
new Chart(document.getElementById('weeklyChart'), {
    type: 'line',
    data: {
        labels: {$weeklyLabelsJson},
        datasets: [{
            label: 'Appointments',
            data: {$weeklyDataJson},
            fill: true,
            backgroundColor: 'rgba(25,135,84,0.1)',
            borderColor: '#198754',
            borderWidth: 2,
            tension: 0.35,
            pointBackgroundColor: '#198754',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});

// ── Yearly Bar Chart ────────────────────────────────────
new Chart(document.getElementById('yearlyChart'), {
    type: 'bar',
    data: {
        labels: {$yearlyLabelsJson},
        datasets: [{
            label: 'Total',
            data: {$yearlyDataJson},
            backgroundColor: 'rgba(111,66,193,0.75)',
            borderColor: '#6f42c1',
            borderWidth: 1,
            borderRadius: 4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>
JS;

require_once 'includes/footer.php';
?>
