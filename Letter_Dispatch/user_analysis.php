<?php
require "config.php";
checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';

// --- DATA CALCULATION ENGINE ---

// Fetch Users and raw counts
$sql = "
    SELECT 
        u.username, 
        u.rank, 
        u.unit, 
        u.desk,
        (SELECT COUNT(*) FROM dispatches d WHERE d.entered_by = u.username) as count_dispatch,
        (SELECT COUNT(*) FROM task_letters t WHERE t.created_by = u.username) as count_tasks_total,
        (SELECT COUNT(*) FROM task_letters t WHERE t.created_by = u.username AND t.status = 'Completed') as count_tasks_done
    FROM users u
    WHERE u.username != 'admin' -- Optional: Exclude admin from ranking
    ORDER BY (count_dispatch + count_tasks_total) DESC
";

$result = $conn->query($sql);

$performance_data = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Calculate Total Volume
        $total_work = $row['count_dispatch'] + $row['count_tasks_total'];
        
        // Calculate Efficiency % (Avoid division by zero)
        $efficiency = 0;
        if ($row['count_tasks_total'] > 0) {
            $efficiency = round(($row['count_tasks_done'] / $row['count_tasks_total']) * 100);
        } elseif ($row['count_tasks_total'] == 0 && $row['count_dispatch'] > 0) {
            // If they only do dispatches, they are 100% efficient at dispatches
            $efficiency = 100; 
        }

        // Determine Grade
        if ($efficiency >= 90) { $grade = 'A'; $grade_class = 'grade-a'; }
        elseif ($efficiency >= 75) { $grade = 'B'; $grade_class = 'grade-b'; }
        elseif ($efficiency >= 50) { $grade = 'C'; $grade_class = 'grade-c'; }
        else { $grade = 'D'; $grade_class = 'grade-d'; }

        // Add to array
        $row['total_work'] = $total_work;
        $row['efficiency'] = $efficiency;
        $row['grade'] = $grade;
        $row['grade_class'] = $grade_class;
        
        $performance_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Performance Scorecard</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Roboto',sans-serif;}
body{display:flex;min-height:100vh;background:#f0f2f5;}

/* --- SIDEBAR --- */
.sidebar{width:220px;background:#004d99;color:#fff;position:fixed;top:0;left:0;height:100vh;}
.sidebar h2{padding:18px;text-align:center;background:#003366;}
.sidebar ul{list-style:none;margin-top:10px;}
.sidebar ul li a{display:block;padding:12px 20px;color:#fff;text-decoration:none;border-bottom:1px solid rgba(255,255,255,0.2);}
.sidebar ul li a:hover, .sidebar ul li a.active{background:#0066cc;}

.main-content{margin-left:220px;width:calc(100% - 220px);display:flex;flex-direction:column;}

/* --- NAVBAR --- */
.navbar{background-color:#007BFF;color:#fff;padding:12px 25px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 10px rgba(0,0,0,0.2);position:sticky;top:0;z-index:10;}
.navbar .logo{font-size:1.5rem;font-weight:bold;}
.navbar ul{list-style:none;display:flex;gap:16px;align-items:center;font-size:13px;}
.navbar a{color:#fff;text-decoration:none;font-weight:500;padding:10px 14px;border-radius:6px;transition:0.3s;}
.navbar a:hover{background:#0056b3;}
.navbar li{position:relative;}
.navbar li ul{display:none;position:absolute;top:35px;left:0;background:#007BFF;border-radius:6px;padding:8px 0;min-width:160px;box-shadow:0 4px 10px rgba(0,0,0,0.2);}
.navbar li:hover ul{display:block;}
.navbar li ul li a{padding:8px 15px;display:block;font-size:13px;}
.navbar li ul li a:hover{background:#0056b3;}
.right-section { display: flex; align-items: center; gap: 15px; }
.user-info{position:relative;}
.user-info-btn{background:#0056b3; color:#fff; border:none; padding:8px 12px; border-radius:6px; cursor:pointer; font-weight: 500;}
.user-info-btn:hover{background:#004494;}
.user-info-dropdown{display:none;position:absolute;right:0;top:40px;background:#fff;color:#333;padding:12px 15px;border-radius:8px;min-width:200px;box-shadow:0 4px 10px rgba(0,0,0,0.2); z-index:101;}
.user-info:hover .user-info-dropdown{display:block;}
.logout-btn{background:#ff4d4d;color:#fff;border:none;padding:8px 14px;border-radius:6px;cursor:pointer;}

/* --- PERFORMANCE TABLE STYLES --- */
.container { padding: 30px; }

.card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.section-title {
    color: #004d99;
    font-size: 1.5rem;
    margin-bottom: 20px;
    border-bottom: 2px solid #f0f2f5;
    padding-bottom: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.perf-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.perf-table th {
    text-align: left;
    padding: 15px;
    background-color: #f8f9fa;
    color: #555;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #eee;
}

.perf-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
    color: #333;
    font-size: 14px;
}

.perf-table tr:hover {
    background-color: #f9fbfd;
}

/* Ranking Circle */
.rank-circle {
    width: 30px; height: 30px;
    background: #e9ecef;
    color: #555;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: bold;
    font-size: 14px;
}
.rank-1 { background: #ffd700; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.2); } /* Gold */
.rank-2 { background: #c0c0c0; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.2); } /* Silver */
.rank-3 { background: #cd7f32; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.2); } /* Bronze */

/* Progress Bar */
.progress-container {
    width: 100%;
    background-color: #e9ecef;
    border-radius: 10px;
    height: 8px;
    margin-top: 5px;
    overflow: hidden;
}
.progress-bar {
    height: 100%;
    border-radius: 10px;
    transition: width 0.5s ease;
    /* Force color print */
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* Grades */
.grade-badge {
    width: 35px; height: 35px;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    font-weight: bold;
    font-size: 16px;
    color: #fff;
    /* Force color print */
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
.grade-a { background-color: #28a745; box-shadow: 0 2px 5px rgba(40, 167, 69, 0.3); }
.grade-b { background-color: #17a2b8; box-shadow: 0 2px 5px rgba(23, 162, 184, 0.3); }
.grade-c { background-color: #ffc107; box-shadow: 0 2px 5px rgba(255, 193, 7, 0.3); color: #333; }
.grade-d { background-color: #dc3545; box-shadow: 0 2px 5px rgba(220, 53, 69, 0.3); }

/* Text Highlights */
.txt-bold { font-weight: 700; }
.txt-muted { color: #888; font-size: 12px; }

.print-btn {
    background: #6c757d; color: #fff; border: none; padding: 8px 16px; 
    border-radius: 6px; cursor: pointer; font-size: 14px;
}
.print-btn:hover { background: #5a6268; }

footer{text-align:center;padding:10px;background:#004d99;color:#fff;margin-top:auto;}

/* --- PRINT STYLES --- */
@media print {
    .sidebar, .navbar, footer, .print-btn { display: none !important; }
    .main-content { margin-left: 0; width: 100%; }
    body { background: #fff; }
    .card { box-shadow: none; border: 1px solid #ddd; }
    .section-title { border-bottom: 2px solid #333; color: #000; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Dashboards</h2>
    <ul>
        <li><a href="home.php">Home</a></li>
        <li><a href="dashboard_task.php">Task Letters Dashboard</a></li>
        <li><a href="user_performance.php" class="active">Performance Scorecard</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    
    <!-- Navbar -->
    <div class="navbar">
        <div class="logo">Performance Scorecard</div>
        <ul>
            <li><a href="home.php">Home</a></li>
            <li><a href="#">Dispatch ▾</a>
                <ul>
                    <li><a href="dispatch.php">Add Dispatch</a></li>
                    <li><a href="view_dispatch.php">View Dispatch</a></li>
                </ul>
            </li>
        </ul>
        <div class="right-section">
            <div class="user-info"><button class="user-info-btn"><?= htmlspecialchars($username) ?></button></div>
            <form action="logout.php" method="post"><button class="logout-btn">Logout</button></form>
        </div>
    </div>

    <div class="container">
        
        <div class="card">
            <div class="section-title">
                <span>🏆 User Leaderboard & Efficiency Scores</span>
                <button onclick="window.print()" class="print-btn">🖨️ Print Report</button>
            </div>

            <table class="perf-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">Rank</th>
                        <th>User Profile</th>
                        <th>Total Volume</th>
                        <th>Task Completion Rate (Efficiency)</th>
                        <th style="text-align:center;">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank_counter = 1;
                    if(!empty($performance_data)): 
                        foreach($performance_data as $u): 
                            // Rank Class Logic
                            $rClass = '';
                            if($rank_counter == 1) $rClass = 'rank-1';
                            elseif($rank_counter == 2) $rClass = 'rank-2';
                            elseif($rank_counter == 3) $rClass = 'rank-3';
                            
                            // Progress Bar Color based on efficiency
                            $barColor = ($u['efficiency'] >= 80) ? '#28a745' : (($u['efficiency'] >= 50) ? '#ffc107' : '#dc3545');
                    ?>
                    <tr>
                        <td>
                            <div class="rank-circle <?= $rClass ?>"><?= $rank_counter ?></div>
                        </td>
                        <td>
                            <div class="txt-bold" style="font-size:15px; color:#004d99;"><?= htmlspecialchars($u['username']) ?></div>
                            <div class="txt-muted"><?= htmlspecialchars($u['rank']) ?> • <?= htmlspecialchars($u['unit']) ?> • Desk: <?= htmlspecialchars($u['desk']) ?></div>
                        </td>
                        <td>
                            <div class="txt-bold" style="font-size:16px;"><?= $u['total_work'] ?></div>
                            <div class="txt-muted">Actions</div>
                        </td>
                        <td style="width: 30%;">
                            <div style="display:flex; justify-content:space-between; font-size:13px; font-weight:bold;">
                                <span><?= $u['count_tasks_done'] ?> / <?= $u['count_tasks_total'] ?> Tasks</span>
                                <span><?= $u['efficiency'] ?>%</span>
                            </div>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: <?= $u['efficiency'] ?>%; background-color: <?= $barColor ?>;"></div>
                            </div>
                        </td>
                        <td align="center">
                            <div class="grade-badge <?= $u['grade_class'] ?>"><?= $u['grade'] ?></div>
                        </td>
                    </tr>
                    <?php 
                        $rank_counter++;
                        endforeach; 
                    else: 
                    ?>
                        <tr><td colspan="5" align="center">No user activity found to rank.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>
</body>
</html>