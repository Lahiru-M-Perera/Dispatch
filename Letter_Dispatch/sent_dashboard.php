<?php
require "config.php";
checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';
$rank = $_SESSION['rank'] ?? '-';
$unit = $_SESSION['unit'] ?? '-';

$today = date("Y-m-d");
$lastWeek = date("Y-m-d", strtotime("-7 days"));
$lastMonth = date("Y-m-d", strtotime("-30 days"));

// Filters
$desk_filter = $_GET['desk'] ?? '';
$agency_filter = $_GET['agency'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Fetch distinct desks
$desks = [];
$desk_query = $conn->query("SELECT DISTINCT desk FROM sent_letters WHERE desk IS NOT NULL AND desk != '' ORDER BY desk ASC");
while ($d = $desk_query->fetch_assoc()) {
    $desks[] = $d['desk'];
}

// Fetch distinct agencies for filter
$agencies = [];
$agency_query = $conn->query("SELECT DISTINCT receiver FROM sent_letters WHERE receiver IS NOT NULL AND receiver != '' ORDER BY receiver ASC");
while ($a = $agency_query->fetch_assoc()) {
    $agencies[] = $a['receiver'];
}

// Build filter SQL
$filter_sql = "";
if (!empty($desk_filter)) {
    $desk_safe = $conn->real_escape_string($desk_filter);
    $filter_sql .= " AND sl.desk = '$desk_safe' ";
}
if (!empty($agency_filter)) {
    $agency_safe = $conn->real_escape_string($agency_filter);
    $filter_sql .= " AND sl.receiver = '$agency_safe' ";
}
if (!empty($date_from) && !empty($date_to)) {
    $date_from_safe = $conn->real_escape_string($date_from);
    $date_to_safe = $conn->real_escape_string($date_to);
    $filter_sql .= " AND DATE(sl.created_at) BETWEEN '$date_from_safe' AND '$date_to_safe' ";
} elseif (!empty($date_from)) {
    $date_from_safe = $conn->real_escape_string($date_from);
    $filter_sql .= " AND DATE(sl.created_at) >= '$date_from_safe' ";
} elseif (!empty($date_to)) {
    $date_to_safe = $conn->real_escape_string($date_to);
    $filter_sql .= " AND DATE(sl.created_at) <= '$date_to_safe' ";
}

// ANALYTICS
// Total sent letters
$total_sent = $conn->query("SELECT COUNT(*) as c FROM sent_letters sl WHERE 1=1 $filter_sql")->fetch_assoc()['c'] ?? 0;

// Sent today
$sent_today = $conn->query("SELECT COUNT(*) as c FROM sent_letters sl WHERE DATE(sl.created_at) = CURDATE() $filter_sql")->fetch_assoc()['c'] ?? 0;

// Sent this week
$sent_week = $conn->query("SELECT COUNT(*) as c FROM sent_letters sl WHERE sl.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) $filter_sql")->fetch_assoc()['c'] ?? 0;

// Sent this month
$sent_month = $conn->query("SELECT COUNT(*) as c FROM sent_letters sl WHERE sl.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) $filter_sql")->fetch_assoc()['c'] ?? 0;

// Top receiving agencies
$top_agencies = [];
$top_agencies_query = $conn->query("SELECT sl.receiver, COUNT(*) as count FROM sent_letters sl WHERE 1=1 $filter_sql GROUP BY sl.receiver ORDER BY count DESC LIMIT 5");
while ($row = $top_agencies_query->fetch_assoc()) {
    $top_agencies[] = $row;
}

// Top sending desks
$top_desks = [];
$top_desks_query = $conn->query("SELECT sl.desk, COUNT(*) as count FROM sent_letters sl WHERE 1=1 $filter_sql GROUP BY sl.desk ORDER BY count DESC LIMIT 5");
while ($row = $top_desks_query->fetch_assoc()) {
    $top_desks[] = $row;
}

// Monthly trend (last 6 months)
$trend_labels = [];
$trend_data = [];
$trend_query = $conn->query("
    SELECT DATE_FORMAT(sl.created_at, '%Y-%m') as month, COUNT(*) as count 
    FROM sent_letters sl 
    WHERE sl.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
    $filter_sql 
    GROUP BY month 
    ORDER BY month ASC
");
while ($row = $trend_query->fetch_assoc()) {
    $dateObj = DateTime::createFromFormat('!Y-m', $row['month']);
    $trend_labels[] = $dateObj->format('M Y');
    $trend_data[] = $row['count'];
}

// Letters by desk (chart)
$desk_chart_labels = [];
$desk_chart_data = [];
$desk_chart_query = $conn->query("
    SELECT sl.desk, COUNT(*) as count 
    FROM sent_letters sl 
    WHERE sl.desk IS NOT NULL 
    $filter_sql 
    GROUP BY sl.desk 
    ORDER BY count DESC 
    LIMIT 8
");
while ($row = $desk_chart_query->fetch_assoc()) {
    $desk_chart_labels[] = $row['desk'];
    $desk_chart_data[] = $row['count'];
}

// Letters by agency (chart)
$agency_chart_labels = [];
$agency_chart_data = [];
$agency_chart_query = $conn->query("
    SELECT sl.receiver, COUNT(*) as count 
    FROM sent_letters sl 
    WHERE sl.receiver IS NOT NULL 
    $filter_sql 
    GROUP BY sl.receiver 
    ORDER BY count DESC 
    LIMIT 8
");
while ($row = $agency_chart_query->fetch_assoc()) {
    $agency_chart_labels[] = $row['receiver'];
    $agency_chart_data[] = $row['count'];
}

// Get sent letters data for table
$sent_letters_query = "
    SELECT sl.*, u.name_with_initial, u.rank,
           DATE_FORMAT(sl.created_at, '%Y-%m-%d %H:%i') as formatted_date
    FROM sent_letters sl
    LEFT JOIN users u ON sl.created_by = u.id
    WHERE 1=1 $filter_sql
    ORDER BY sl.created_at DESC
    LIMIT 50
";
$sent_letters_result = $conn->query($sent_letters_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sent Letters Dashboard</title>
<script src="js/chart.min.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial, Helvetica, sans-serif;}
body{min-height:100vh;background:#f0f2f5;}

/* MAIN CONTENT FULL WIDTH */
.main-content { width:100%; display:flex; flex-direction:column; }

/* --- NAVBAR --- */
.navbar{
    background-color: #007BFF;
    color:#fff;
    padding:12px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 4px 10px rgba(0,0,0,0.2);
    position:sticky;
    top:0;
    z-index:100;
}
.navbar .logo{font-size:1.5rem;font-weight:bold;}
.navbar ul{list-style:none;display:flex;gap:16px;align-items:center;font-size:13px;}
.navbar a{color: #fff;text-decoration:none;font-weight:500;padding:10px 14px;border-radius:6px;transition:0.3s;}
.navbar a:hover{background: #0056b3;}

/* USER INFO */
.right-section { display: flex; align-items: center; gap: 15px; }

/* DASHBOARD STYLES */
.container { padding: 25px; }

/* Filter Section */
.filter-section {
    background: #fff;
    padding: 15px 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    margin-bottom: 25px;
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: center;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-group label {
    font-weight: 500;
    color: #333;
    font-size: 13px;
    white-space: nowrap;
}

.filter-select, .filter-input {
    padding: 6px 10px;
    border-radius: 4px;
    border: 1px solid #ccc;
    outline: none;
    background: white;
    font-size: 13px;
    min-width: 150px;
}

.filter-btn {
    padding: 6px 15px;
    background: #28a745;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    font-size: 13px;
    transition: 0.3s;
}

.filter-btn:hover {
    background: #218838;
}

.filter-btn.secondary {
    background: #6c757d;
}

.filter-btn.secondary:hover {
    background: #545b62;
}

/* KPI Grid */
.kpi-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
    gap: 20px; 
    margin-bottom: 25px; 
}

.kpi-card { 
    background: #fff; 
    padding: 20px; 
    border-radius: 10px; 
    box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
    border-left: 5px solid #28a745; 
}

.kpi-card h4 { 
    font-size: 14px; 
    color: #666; 
    font-weight: 500; 
    margin-bottom: 8px; 
}

.kpi-card .number { 
    font-size: 28px; 
    font-weight: 700; 
    color: #333; 
}

.kpi-card.danger { border-left-color: #dc3545; }
.kpi-card.success { border-left-color: #28a745; }
.kpi-card.warning { border-left-color: #ffc107; }
.kpi-card.info { border-left-color: #17a2b8; }

.analytics-row { 
    display: grid; 
    grid-template-columns: 1fr 1fr; 
    gap: 20px; 
    margin-bottom: 25px; 
}

@media(max-width: 900px) { 
    .analytics-row { 
        grid-template-columns: 1fr; 
    } 
}

.chart-card { 
    background: #fff; 
    padding: 20px; 
    border-radius: 12px; 
    box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
    height: 350px; 
}

.chart-card h4 {
    text-align:center; 
    margin-bottom:10px; 
    color:#555;
}

.dashboard-cards { 
    display:grid; 
    grid-template-columns:repeat(auto-fit,minmax(450px,1fr)); 
    gap:20px; 
    margin-bottom: 25px;
}

.card { 
    background: #fff; 
    padding:20px; 
    border-radius:12px; 
    box-shadow:0 4px 15px rgba(0,0,0,0.15); 
}

.card h3 { 
    margin-bottom:12px; 
    color: #007BFF; 
    border-bottom: 2px solid #f0f2f5; 
    padding-bottom: 10px; 
}

.info-table { 
    width:100%; 
    border-collapse:collapse; 
}

.info-table th { 
    background: #007BFF; 
    color:#fff; 
    padding:10px; 
    font-size:13px; 
    text-align: left; 
}

.info-table td { 
    padding:10px; 
    font-size:13px; 
    border-bottom:1px solid #eee; 
    vertical-align:top; 
}

.filter-form { 
    margin-bottom: 15px; 
    background: #e9ecef; 
    padding: 10px; 
    border-radius: 6px; 
    display: inline-block; 
}

.filter-form select { 
    padding:6px 10px; 
    border-radius:4px; 
    border:1px solid #ccc; 
    outline:none; 
}

footer { 
    text-align:center; 
    padding:10px; 
    background: #007BFF; 
    color:#fff; 
    margin-top:auto;
    font-size: 13px; 
}
</style>
</head>
<body>

<div class="main-content">
    
    <div class="navbar">
        <div class="logo">Sent Letters Dashboard</div>
        <ul>
           <li><a href="home.php">Home</a></li>
           <li><a href="task_dashboard.php">Task Dashboard</a></li>
           <li><a href="report_out.php">Add Sent Letter</a></li>
          
        </ul>
    </div>

    <div class="container">
        
        <!-- Filter Section -->
        <form method="get" class="filter-form">
            <label style="font-weight: 500; color:#333;">Filter by Desk: </label>
            <select name="desk" onchange="this.form.submit()">
                <option value="">-- All Desks --</option>
                <?php foreach($desks as $desk): ?>
                    <option value="<?= htmlspecialchars($desk) ?>" <?= ($desk_filter == $desk ? 'selected' : '') ?>>
                        <?= htmlspecialchars($desk) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label style="font-weight: 500; color:#333; margin-left: 15px;">Receiving Agency: </label>
            <select name="agency" onchange="this.form.submit()">
                <option value="">-- All Agencies --</option>
                <?php foreach($agencies as $agency): ?>
                    <option value="<?= htmlspecialchars($agency) ?>" <?= ($agency_filter == $agency ? 'selected' : '') ?>>
                        <?= htmlspecialchars($agency) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label style="font-weight: 500; color:#333; margin-left: 15px;">From Date: </label>
            <input type="date" name="date_from" value="<?= $date_from ?>" onchange="this.form.submit()" style="padding:6px 10px; border-radius:4px; border:1px solid #ccc;">
            
            <label style="font-weight: 500; color:#333; margin-left: 10px;">To Date: </label>
            <input type="date" name="date_to" value="<?= $date_to ?>" onchange="this.form.submit()" style="padding:6px 10px; border-radius:4px; border:1px solid #ccc;">
            
            <a href="sent_dashboard.php" style="margin-left: 15px; padding:6px 15px; background: #6c757d; color: white; border: none; border-radius: 4px; text-decoration: none; font-size: 13px;">
                Clear Filters
            </a>
        </form>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card"><h4>Total Sent Letters</h4><div class="number"><?= $total_sent ?></div></div>
            <div class="kpi-card warning"><h4>Sent Today</h4><div class="number"><?= $sent_today ?></div></div>
            <div class="kpi-card info"><h4>Sent This Week</h4><div class="number"><?= $sent_week ?></div></div>
            <div class="kpi-card success"><h4>Sent This Month</h4><div class="number"><?= $sent_month ?></div></div>
        </div>

        <div class="analytics-row">
            <div class="chart-card">
                <h4>Monthly Dispatch Trend (Last 6 Months)</h4>
                <div style="position: relative; height: 280px;"><canvas id="trendChart"></canvas></div>
            </div>
            <div class="chart-card">
                <h4>Letters by Desk</h4>
                <div style="position: relative; height: 280px;"><canvas id="deskChart"></canvas></div>
            </div>
        </div>

        <div class="analytics-row">
            <div class="chart-card">
                <h4>Letters by Receiving Agency</h4>
                <div style="position: relative; height: 280px;"><canvas id="agencyChart"></canvas></div>
            </div>
            <div class="chart-card">
                <h4>Top Receiving Agencies</h4>
                <div style="position: relative; height: 280px;"><canvas id="topAgenciesChart"></canvas></div>
            </div>
        </div>

        <!-- Top Agencies and Desks -->
        <div class="dashboard-cards">
            <div class="card">
                <h3>Top 5 Receiving Agencies</h3>
                <table class="info-table">
                    <tr><th>Agency</th><th>Letters Received</th><th>Percentage</th></tr>
                    <?php if(!empty($top_agencies)): 
                        foreach($top_agencies as $agency): 
                            $percentage = $total_sent > 0 ? round(($agency['count'] / $total_sent) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($agency['receiver']) ?></td>
                            <td><?= $agency['count'] ?></td>
                            <td><?= $percentage ?>%</td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" style="text-align:center;">No agency data available</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="card">
                <h3>Top 5 Sending Desks</h3>
                <table class="info-table">
                    <tr><th>Desk</th><th>Letters Sent</th><th>Percentage</th></tr>
                    <?php if(!empty($top_desks)): 
                        foreach($top_desks as $desk): 
                            $percentage = $total_sent > 0 ? round(($desk['count'] / $total_sent) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($desk['desk']) ?></td>
                            <td><?= $desk['count'] ?></td>
                            <td><?= $percentage ?>%</td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" style="text-align:center;">No desk data available</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- Recent Sent Letters -->
        <div class="card">
            <h3>Recent Sent Letters (Last 50)</h3>
            <table class="info-table">
                <tr>
                    <th>Ref No</th>
                    <th>Title</th>
                    <th>Receiver</th>
                    <th>Desk</th>
                    <th>Sent By</th>
                    <th>Date & Time</th>
                </tr>
                <?php if($sent_letters_result && $sent_letters_result->num_rows > 0): 
                    while($row = $sent_letters_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['letter_ref']) ?></td>
                        <td>
                            <?= htmlspecialchars(mb_strimwidth($row['title'], 0, 50, '...')) ?>
                            <?php if(!empty($row['comment'])): ?>
                                <br><small style="color: #666;"><?= htmlspecialchars(mb_strimwidth($row['comment'], 0, 30, '...')) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['receiver']) ?></td>
                        <td><?= htmlspecialchars($row['desk']) ?></td>
                        <td>
                            <?php if(!empty($row['name_with_initial'])): ?>
                                <?= htmlspecialchars($row['rank']) ?> <?= htmlspecialchars($row['name_with_initial']) ?>
                            <?php else: ?>
                                <span style="color: #999;">Unknown</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['formatted_date']) ?>
                            <?php if(!empty($row['file_path'])): ?>
                                <br><a href="<?= htmlspecialchars($row['file_path']) ?>" target="_blank" style="color: #28a745; font-size: 11px;">
                                    📎 Attachment
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="6" style="text-align:center;">No sent letters found</td></tr>
                <?php endif; ?>
            </table>
        </div>

    </div>
    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>

<script>
// Chart Data
const trendData = {
    labels: <?= json_encode($trend_labels) ?>,
    values: <?= json_encode($trend_data) ?>
};

const deskChartData = {
    labels: <?= json_encode($desk_chart_labels) ?>,
    values: <?= json_encode($desk_chart_data) ?>
};

const agencyChartData = {
    labels: <?= json_encode($agency_chart_labels) ?>,
    values: <?= json_encode($agency_chart_data) ?>
};

const topAgenciesData = {
    labels: <?= json_encode(array_column($top_agencies, 'receiver')) ?>,
    values: <?= json_encode(array_column($top_agencies, 'count')) ?>
};

// Trend Chart
new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: { 
        labels: trendData.labels, 
        datasets: [{ 
            label: 'Letters Sent', 
            data: trendData.values, 
            borderColor: '#28a745', 
            backgroundColor: 'rgba(40, 167, 69, 0.1)', 
            fill: true,
            tension: 0.3 
        }] 
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: {beginAtZero:true} } }
});

// Desk Chart
new Chart(document.getElementById('deskChart'), {
    type: 'bar',
    data: { 
        labels: deskChartData.labels, 
        datasets: [{ 
            label: 'Letters Sent', 
            data: deskChartData.values, 
            backgroundColor: '#17a2b8' 
        }] 
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: {display:false} }, scales: { y: {beginAtZero:true} } }
});

// Agency Chart
new Chart(document.getElementById('agencyChart'), {
    type: 'bar',
    data: { 
        labels: agencyChartData.labels, 
        datasets: [{ 
            label: 'Letters Received', 
            data: agencyChartData.values, 
            backgroundColor: '#ffc107' 
        }] 
    },
    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: {display:false} }, scales: { x: {beginAtZero:true} } }
});

// Top Agencies Chart
new Chart(document.getElementById('topAgenciesChart'), {
    type: 'doughnut',
    data: { 
        labels: topAgenciesData.labels, 
        datasets: [{ 
            data: topAgenciesData.values, 
            backgroundColor: ['#28a745','#17a2b8','#ffc107','#dc3545','#6c757d'] 
        }] 
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: {position:'bottom'} } }
});
</script>
</body>
</html>