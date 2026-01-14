<?php
require "config.php";
checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';
$rank = $_SESSION['rank'] ?? '-';
$unit = $_SESSION['unit'] ?? '-';

$today = date("Y-m-d");
$next3 = date("Y-m-d", strtotime("+3 days"));

// Desk filter
$desk_filter = $_GET['desk'] ?? '';

// --- Fetch distinct desks ---
$desks = [];
$desk_query = $conn->query("SELECT DISTINCT desk FROM users WHERE desk IS NOT NULL AND desk != '' ORDER BY desk ASC");
while ($d = $desk_query->fetch_assoc()) {
    $desks[] = $d['desk'];
}

// --- ANALYTICS LOGIC ---

$filter_sql = "";
if (!empty($desk_filter)) {
    $desk_safe = $conn->real_escape_string($desk_filter);
    $filter_sql = " AND created_by IN (SELECT username FROM users WHERE desk = '$desk_safe') ";
}

// KPI Counts
$total_tasks = $conn->query("SELECT COUNT(*) as c FROM task_letters WHERE 1=1 $filter_sql")->fetch_assoc()['c'] ?? 0;
$total_pending = $conn->query("SELECT COUNT(*) as c FROM task_letters WHERE status IN ('Pending', 'Partially Replied') $filter_sql")->fetch_assoc()['c'] ?? 0;
$total_completed = $conn->query("SELECT COUNT(*) as c FROM task_letters WHERE status = 'Completed' $filter_sql")->fetch_assoc()['c'] ?? 0;
$total_overdue = $conn->query("SELECT COUNT(*) as c FROM task_letters WHERE status IN ('Pending', 'Partially Replied') AND request_date < '$today' $filter_sql")->fetch_assoc()['c'] ?? 0;

// Chart: Status Distribution
$chart_status_labels = [];
$chart_status_data = [];
$status_res = $conn->query("SELECT status, COUNT(*) as c FROM task_letters WHERE 1=1 $filter_sql GROUP BY status");
while($row = $status_res->fetch_assoc()){
    $chart_status_labels[] = $row['status'];
    $chart_status_data[] = $row['c'];
}

// Chart: Pending by Desk
$chart_desk_labels = [];
$chart_desk_data = [];
$desk_res = $conn->query("SELECT u.desk, COUNT(tl.id) as c FROM task_letters tl JOIN users u ON tl.created_by = u.username WHERE tl.status IN ('Pending', 'Partially Replied') GROUP BY u.desk ORDER BY c DESC LIMIT 5");
while($row = $desk_res->fetch_assoc()){
    $chart_desk_labels[] = $row['desk'];
    $chart_desk_data[] = $row['c'];
}

// Monthly Task Volume (Last 6 Months)
$trend_labels = [];
$trend_data = [];
$trend_sql = "
    SELECT DATE_FORMAT(request_date, '%Y-%m') as m, COUNT(*) as c 
    FROM task_letters 
    WHERE request_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
    $filter_sql 
    GROUP BY m 
    ORDER BY m ASC
";
$trend_res = $conn->query($trend_sql);
while($row = $trend_res->fetch_assoc()){
    $dateObj   = DateTime::createFromFormat('!Y-m', $row['m']);
    $monthName = $dateObj->format('M Y');
    $trend_labels[] = $monthName;
    $trend_data[] = $row['c'];
}

// Agency Bottlenecks (Pending)
$agency_pending_counts = [];
$p_sql = "SELECT id, assigned_agencies FROM task_letters WHERE status != 'Completed' $filter_sql";
$p_res = $conn->query($p_sql);

$all_agencies = [];
$ag_q = $conn->query("SELECT id, agency_name FROM agency");
while($r = $ag_q->fetch_assoc()) { $all_agencies[$r['id']] = $r['agency_name']; }

while($task = $p_res->fetch_assoc()){
    $ids = explode(",", $task['assigned_agencies']);
    foreach($ids as $aid){
        $aid = trim($aid);
        if(empty($aid)) continue;
        $has_reply = $conn->query("SELECT 1 FROM task_replies WHERE task_id = {$task['id']} AND agency_id = $aid")->num_rows;
        if($has_reply == 0){
            if(!isset($agency_pending_counts[$aid])) $agency_pending_counts[$aid] = 0;
            $agency_pending_counts[$aid]++;
        }
    }
}
arsort($agency_pending_counts);

$bottleneck_labels = [];
$bottleneck_data = [];
foreach($agency_pending_counts as $aid => $count){
    $bottleneck_labels[] = $all_agencies[$aid] ?? "Unknown Agency";
    $bottleneck_data[] = $count;
}

// --- FUNCTIONS ---

function getPendingAgencies($conn, $task_id, $assigned_agencies) {
    $agencies = explode(",", $assigned_agencies);
    $pending = [];
    foreach ($agencies as $agID) {
        $agID = trim($agID);
        if ($agID == "") continue;
        $replyCheck = $conn->query("SELECT id FROM task_replies WHERE task_id = $task_id AND agency_id = $agID");
        if ($replyCheck->num_rows == 0) {
            $agNameData = $conn->query("SELECT agency_name FROM agency WHERE id = $agID")->fetch_assoc();
            if ($agNameData) $pending[] = $agNameData['agency_name'];
        }
    }
    return $pending;
}

function buildTaskQuery($date1, $date2, $desk_filter, $conn) {
    $query = "
        SELECT tl.id, tl.letter_ref, tl.letter_date, tl.request_date, tl.Title, tl.assigned_agencies
        FROM task_letters AS tl
        JOIN users AS u ON tl.created_by = u.username
        WHERE tl.status IN ('Pending','Partially Replied')
    ";

    if ($date1 && $date2) {
        $query .= " AND tl.request_date BETWEEN '$date1' AND '$date2'";
    } elseif ($date1 && !$date2) {
        $query .= " AND tl.request_date < '$date1'";
    }

    if (!empty($desk_filter)) {
        $desk_safe = $conn->real_escape_string($desk_filter);
        $query .= " AND u.desk = '$desk_safe'";
    }
    $query .= " ORDER BY tl.request_date ASC";
    return $conn->query($query);
}

// Overdue & Upcoming
$overdue_result = buildTaskQuery($today, null, $desk_filter, $conn);
$upcoming_result = buildTaskQuery($today, $next3, $desk_filter, $conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Advanced Analytics - Dashboard</title>
<script src="js/chart.min.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial, Helvetica, sans-serif;}
body{min-height:100vh;background: #f0f2f5;}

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
.navbar a{color:#fff;text-decoration:none;font-weight:500;padding:10px 14px;border-radius:6px;transition:0.3s;}
.navbar a:hover{background: #0056b3;}
.navbar li{position:relative;}
.navbar li ul{
    display:none;
    position:absolute;
    top:25px;
    left:0;
    background:#007BFF;
    border-radius:6px;
    padding:8px 0;
    min-width:160px;
    box-shadow:0 4px 10px rgba(0,0,0,0.2);
}
.navbar li:hover ul{display:block;}
.navbar li ul li a{padding:8px 15px;display:block;font-size:13px;}
.navbar li ul li a:hover{background:#0056b3;}

/* USER INFO */
.right-section { display: flex; align-items: center; gap: 15px; }
.user-info{position:relative;}
.user-info-btn{background:#0056b3;color:#fff;border:none;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:500;}
.user-info-btn:hover{background:#004494;}
.user-info-dropdown{
    display:none;
    position:absolute;
    right:0;
    top:40px;
    background:#fff;
    color:#333;
    padding:12px 15px;
    border-radius:8px;
    min-width:200px;
    box-shadow:0 4px 10px rgba(0,0,0,0.2);
    z-index: 101;
}

/* DASHBOARD STYLES */
.container { padding: 25px; }
.kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 25px; }
.kpi-card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #007BFF; }
.kpi-card h4 { font-size: 14px; color: #666; font-weight: 500; margin-bottom: 8px; }
.kpi-card .number { font-size: 28px; font-weight: 700; color: #333; }
.kpi-card.danger { border-left-color: #dc3545; }
.kpi-card.success { border-left-color: #28a745; }
.kpi-card.warning { border-left-color: #ffc107; }

.analytics-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
@media(max-width: 900px) { .analytics-row { grid-template-columns: 1fr; } }
.chart-card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); height: 350px; }

.dashboard-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(450px,1fr)); gap:20px; }
.card { background:#fff; padding:20px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.15); }
.card h3 { margin-bottom:12px; color:#004d99; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; }
.info-table { width:100%; border-collapse:collapse; }
.info-table th { background:#004d99; color:#fff; padding:10px; font-size:13px; text-align: left; }
.info-table td { padding:10px; font-size:13px; border-bottom:1px solid #eee; vertical-align:top; }
.filter-form { margin-bottom: 15px; background: #e9ecef; padding: 10px; border-radius: 6px; display: inline-block; }
.filter-form select { padding:6px 10px; border-radius:4px; border:1px solid #ccc; outline:none; }
footer { text-align:center; padding:10px; background:#004d99; color:#fff; margin-top:auto; }
</style>
</head>
<body>

<div class="main-content">
    
    <div class="navbar">
        <div class="logo">Task Letters Dashboard</div>
        <ul>
           <li><a href="home.php">Home</a></li>
           <li><a href="task_letters.php">Add Task</a></li>
            
        </ul>
        
    </div>

    <div class="container">
        
        <form method="get" class="filter-form">
            <label style="font-weight: 500; color:#333;">Global Filter by Desk: </label>
            <select name="desk" onchange="this.form.submit()">
                <option value="">-- All Desks --</option>
                <?php foreach($desks as $desk): ?>
                    <option value="<?= htmlspecialchars($desk) ?>" <?= ($desk_filter == $desk ? 'selected' : '') ?>>
                        <?= htmlspecialchars($desk) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="kpi-grid">
            <div class="kpi-card"><h4>Total Tasks</h4><div class="number"><?= $total_tasks ?></div></div>
            <div class="kpi-card warning"><h4>Pending</h4><div class="number"><?= $total_pending ?></div></div>
            <div class="kpi-card success"><h4>Completed</h4><div class="number"><?= $total_completed ?></div></div>
            <div class="kpi-card danger"><h4>Overdue</h4><div class="number"><?= $total_overdue ?></div></div>
        </div>

        <div class="analytics-row">
            <div class="chart-card">
                <h4 style="text-align:center; margin-bottom:10px; color:#555;">Task Status Distribution</h4>
                <div style="position: relative; height: 280px;"><canvas id="statusChart"></canvas></div>
            </div>
            <div class="chart-card">
                <h4 style="text-align:center; margin-bottom:10px; color:#555;">Pending Tasks by Desk</h4>
                <div style="position: relative; height: 280px;"><canvas id="deskChart"></canvas></div>
            </div>
        </div>

        <div class="analytics-row">
            <div class="chart-card">
                <h4 style="text-align:center; margin-bottom:10px; color:#555;">Monthly Task Volume (Last 6 Months)</h4>
                <div style="position: relative; height: 280px;"><canvas id="trendChart"></canvas></div>
            </div>
            <div class="chart-card">
                <h4 style="text-align:center; margin-bottom:10px; color:#555;">Agency Bottlenecks (All Pending Replies)</h4>
                <div style="position: relative; height: 280px;"><canvas id="bottleneckChart"></canvas></div>
            </div>
        </div>

        <div class="dashboard-cards">
            <div class="card">
                <h3>🔴 Overdue Letters</h3>
                <table class="info-table">
                    <tr><th>Ref</th><th>Title</th><th>Req. Date</th><th>Pending Agencies</th></tr>
                    <?php if($overdue_result->num_rows > 0): while($row = $overdue_result->fetch_assoc()): 
                        $pending = getPendingAgencies($conn, $row['id'], $row['assigned_agencies']); ?>
                        <tr>
                            <td><?= htmlspecialchars($row['letter_ref']) ?></td>
                            <td><?= htmlspecialchars($row['Title']) ?></td>
                            <td style="color:red; font-weight:bold;"><?= htmlspecialchars($row['request_date']) ?></td>
                            <td><?php foreach ($pending as $ag) echo "<div>• " . htmlspecialchars($ag) . "</div>"; ?></td>
                        </tr>
                    <?php endwhile; else: ?><tr><td colspan="4" style="text-align:center;">No overdue letters.</td></tr><?php endif; ?>
                </table>
            </div>

            <div class="card">
                <h3>🟡 Upcoming Deadlines (Next 3 Days)</h3>
                <table class="info-table">
                    <tr><th>Ref</th><th>Title</th><th>Req. Date</th><th>Pending Agencies</th></tr>
                    <?php if($upcoming_result->num_rows > 0): while($row = $upcoming_result->fetch_assoc()): 
                        $pending = getPendingAgencies($conn, $row['id'], $row['assigned_agencies']); ?>
                        <tr>
                            <td><?= htmlspecialchars($row['letter_ref']) ?></td>
                            <td><?= htmlspecialchars($row['Title']) ?></td>
                            <td style="color:#e67e22; font-weight:bold;"><?= htmlspecialchars($row['request_date']) ?></td>
                            <td><?php foreach ($pending as $ag) echo "<div>• " . htmlspecialchars($ag) . "</div>"; ?></td>
                        </tr>
                    <?php endwhile; else: ?><tr><td colspan="4" style="text-align:center;">No upcoming deadlines.</td></tr><?php endif; ?>
                </table>
            </div>
        </div>

    </div>
    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>

<script>
const statusData = { labels: <?= json_encode($chart_status_labels) ?>, values: <?= json_encode($chart_status_data) ?> };
const deskData = { labels: <?= json_encode($chart_desk_labels) ?>, values: <?= json_encode($chart_desk_data) ?> };
const trendData = { labels: <?= json_encode($trend_labels) ?>, values: <?= json_encode($trend_data) ?> };
const bottleData = { labels: <?= json_encode($bottleneck_labels) ?>, values: <?= json_encode($bottleneck_data) ?> };

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: { labels: statusData.labels, datasets: [{ data: statusData.values, backgroundColor: ['#007BFF','#28a745','#dc3545','#ffc107'] }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: {position:'bottom'} } }
});

new Chart(document.getElementById('deskChart'), {
    type: 'bar',
    data: { labels: deskData.labels, datasets: [{ label: 'Pending Tasks', data: deskData.values, backgroundColor: '#007BFF' }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: {display:false} }, scales: { y: {beginAtZero:true} } }
});

new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: { 
        labels: trendData.labels, 
        datasets: [{ 
            label: 'Letters Created', 
            data: trendData.values, 
            borderColor: '#28a745', 
            backgroundColor: 'rgba(40, 167, 69, 0.1)', 
            fill: true,
            tension: 0.3 
        }] 
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: {beginAtZero:true} } }
});

new Chart(document.getElementById('bottleneckChart'), {
    type: 'bar',
    data: { 
        labels: bottleData.labels, 
        datasets: [{ label: 'Pending Replies', data: bottleData.values, backgroundColor: '#dc3545', borderRadius: 4 }] 
    },
    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: {display:false} }, scales: { x: {beginAtZero:true} } }
});
</script>
</body>
</html>
