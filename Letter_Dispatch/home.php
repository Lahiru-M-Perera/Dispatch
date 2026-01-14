<?php
require "config.php";
checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';
$rank = $_SESSION['rank'] ?? '-';
$unit = $_SESSION['unit'] ?? '-';

// --- DESK FILTER ---
$selected_desk = $_GET['desk'] ?? '';

// Get all desks from users table
$desks = [];
$desk_query = $conn->query("SELECT DISTINCT desk FROM users WHERE desk IS NOT NULL AND desk != '' ORDER BY desk ASC");
if ($desk_query) {
    while ($row = $desk_query->fetch_assoc()) {
        $desks[] = $row['desk'];
    }
}

// Initialize variables
$total_dispatches = 0;
$total_tasks = 0;
$total_sent = 0;
$pending_tasks = 0;
$today_dispatches = 0;
$monthly_dispatches_count = 0;
$monthly_tasks_count = 0;

// Get usernames for selected desk if filter is applied
$desk_users = [];
if ($selected_desk && $selected_desk !== 'all') {
    $users_query = $conn->prepare("SELECT username FROM users WHERE desk = ?");
    if ($users_query) {
        $users_query->bind_param("s", $selected_desk);
        $users_query->execute();
        $result = $users_query->get_result();
        while ($row = $result->fetch_assoc()) {
            $desk_users[] = $row['username'];
        }
        $users_query->close();
    }
}

// --- STATISTICS CALCULATION ---
$currentMonth = date('m');
$currentYear = date('Y');
$today = date('Y-m-d');

// Helper function to create IN clause
function createInClause($values) {
    if (empty($values)) return "''";
    $quoted = array_map(function($v) {
        return "'" . $v . "'";
    }, $values);
    return implode(',', $quoted);
}

// 1. Total Dispatches
if ($selected_desk && $selected_desk !== 'all' && !empty($desk_users)) {
    $user_list = createInClause($desk_users);
    $sql = "SELECT COUNT(*) as count FROM dispatches WHERE entered_by IN ($user_list)";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $total_dispatches = $row['count'];
    }
} else {
    $result = $conn->query("SELECT COUNT(*) as count FROM dispatches");
    if ($result && $row = $result->fetch_assoc()) {
        $total_dispatches = $row['count'];
    }
}

// 2. Total Task Letters
if ($selected_desk && $selected_desk !== 'all' && !empty($desk_users)) {
    $user_list = createInClause($desk_users);
    $sql = "SELECT COUNT(*) as count FROM task_letters WHERE created_by IN ($user_list)";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $total_tasks = $row['count'];
    }
} else {
    $result = $conn->query("SELECT COUNT(*) as count FROM task_letters");
    if ($result && $row = $result->fetch_assoc()) {
        $total_tasks = $row['count'];
    }
}

// 3. Total Sent Letters
if ($selected_desk && $selected_desk !== 'all' && !empty($desk_users)) {
    // Get user IDs for this desk
    $user_ids = [];
    $users_query = $conn->prepare("SELECT id FROM users WHERE desk = ?");
    if ($users_query) {
        $users_query->bind_param("s", $selected_desk);
        $users_query->execute();
        $result = $users_query->get_result();
        while ($row = $result->fetch_assoc()) {
            $user_ids[] = $row['id'];
        }
        $users_query->close();
        
        if (!empty($user_ids)) {
            $id_list = implode(',', $user_ids);
            $sql = "SELECT COUNT(*) as count FROM sent_letters WHERE created_by IN ($id_list)";
            $result = $conn->query($sql);
            if ($result && $row = $result->fetch_assoc()) {
                $total_sent = $row['count'];
            }
        }
    }
} else {
    $result = $conn->query("SELECT COUNT(*) as count FROM sent_letters");
    if ($result && $row = $result->fetch_assoc()) {
        $total_sent = $row['count'];
    }
}

// 4. Pending Tasks
if ($selected_desk && $selected_desk !== 'all' && !empty($desk_users)) {
    $user_list = createInClause($desk_users);
    $sql = "SELECT COUNT(*) as count FROM task_letters WHERE status = 'Pending' AND created_by IN ($user_list)";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $pending_tasks = $row['count'];
    }
} else {
    $result = $conn->query("SELECT COUNT(*) as count FROM task_letters WHERE status = 'Pending'");
    if ($result && $row = $result->fetch_assoc()) {
        $pending_tasks = $row['count'];
    }
}

// 5. Today's Dispatches
if ($selected_desk && $selected_desk !== 'all' && !empty($desk_users)) {
    $user_list = createInClause($desk_users);
    $sql = "SELECT COUNT(*) as count FROM dispatches WHERE DATE(entered_date) = '$today' AND entered_by IN ($user_list)";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $today_dispatches = $row['count'];
    }
} else {
    $result = $conn->query("SELECT COUNT(*) as count FROM dispatches WHERE DATE(entered_date) = '$today'");
    if ($result && $row = $result->fetch_assoc()) {
        $today_dispatches = $row['count'];
    }
}

// 6. Monthly Dispatches
if ($selected_desk && $selected_desk !== 'all' && !empty($desk_users)) {
    $user_list = createInClause($desk_users);
    $sql = "SELECT COUNT(*) as count FROM dispatches WHERE MONTH(entered_date) = $currentMonth AND YEAR(entered_date) = $currentYear AND entered_by IN ($user_list)";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $monthly_dispatches_count = $row['count'];
    }
} else {
    $result = $conn->query("SELECT COUNT(*) as count FROM dispatches WHERE MONTH(entered_date) = $currentMonth AND YEAR(entered_date) = $currentYear");
    if ($result && $row = $result->fetch_assoc()) {
        $monthly_dispatches_count = $row['count'];
    }
}

// 7. Monthly Tasks
if ($selected_desk && $selected_desk !== 'all' && !empty($desk_users)) {
    $user_list = createInClause($desk_users);
    $sql = "SELECT COUNT(*) as count FROM task_letters WHERE MONTH(created_at) = $currentMonth AND YEAR(created_at) = $currentYear AND created_by IN ($user_list)";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $monthly_tasks_count = $row['count'];
    }
} else {
    $result = $conn->query("SELECT COUNT(*) as count FROM task_letters WHERE MONTH(created_at) = $currentMonth AND YEAR(created_at) = $currentYear");
    if ($result && $row = $result->fetch_assoc()) {
        $monthly_tasks_count = $row['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Home - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Roboto',sans-serif;}
body{display:flex;min-height:100vh;background:#f0f2f5;}

/* --- SIDEBAR --- */
.sidebar{width:220px;background: #004d99;color: #fff;position:fixed;top:0;left:0;height:100vh;font-size:13px;}
.sidebar h2{padding:18px;text-align:center;background: #003366;}
.sidebar ul{list-style:none;margin-top:10px;}
.sidebar ul li a{display:block;padding:12px 20px;color: #fff;text-decoration:none;border-bottom:1px solid rgba(255,255,255,0.2);}
.sidebar ul li a:hover, .sidebar ul li a.active{background: #0066cc;}

.main-content{margin-left:220px;width:calc(100% - 220px);display:flex;flex-direction:column;}

/* --- NAVBAR (Bright Blue Theme) --- */
.navbar{
    background-color: #007BFF;
    color: #fff;
    padding:12px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 4px 10px rgba(0,0,0,0.2);
    position:sticky;
    top:0;
    z-index:10;
}
.navbar .logo{font-size:1.5rem;font-weight:bold;}
.navbar ul{list-style:none;display:flex;gap:16px;align-items:center;font-size:13px;}
.navbar a{color: #fff;text-decoration:none;font-weight:500;padding:10px 14px;border-radius:6px;transition:0.3s;}
.navbar a:hover{background: #0056b3;}

.navbar li{position:relative;}
.navbar li ul{
    display:none; position:absolute; top:25px; left:0;
    background:#007BFF; border-radius:6px; padding:8px 0;
    min-width:160px; box-shadow:0 4px 10px rgba(0,0,0,0.2);
}
.navbar li:hover ul{display:block;}
.navbar li ul li a{padding:8px 15px;display:block;font-size:13px;}
.navbar li ul li a:hover{background:#0056b3;}

/* --- USER INFO --- */
.right-section { display: flex; align-items: center; gap: 15px; }
.user-info{position:relative;}
.user-info-btn{background: #0056b3; color: #fff; border:none; padding:8px 12px; border-radius:6px; cursor:pointer; font-weight: 500;}
.user-info-btn:hover{background: #004494;}
.user-info-dropdown{
    display:none; position:absolute; right:0; top:40px;
    background: #fff; color: #333; padding:12px 12px; font-size: 13px;
    border-radius:8px; min-width:200px; box-shadow:0 4px 10px rgba(0,0,0,0.2); z-index: 101;
}
.user-info:hover .user-info-dropdown{display:block;}
.logout-btn{background:#ff4d4d;color:#fff;border:none;padding:8px 14px;border-radius:6px;cursor:pointer;}
.logout-btn:hover{background:#e60000;}

/* --- HOME PAGE CONTENT --- */
.container { padding: 30px; }

/* Header Card */
.header-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-left: 5px solid #007BFF;
}
.header-card h2 { margin-bottom: 5px; color: #333; }
.header-card p { color: #666; }

/* Dashboard Controls */
.dashboard-controls {
    display: flex;
    gap: 15px;
    align-items: center;
}

.time-display {
    font-size:14px; 
    color:#555; 
    background:#e9ecef; 
    padding:8px 12px; 
    border-radius:6px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}

.time-display #currentTime {
    font-weight: bold;
    font-family: 'Courier New', monospace;
    letter-spacing: 1px;
}

.calendar-toggle-btn {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 3px 10px rgba(40, 167, 69, 0.2);
}

.calendar-toggle-btn:hover {
    background: linear-gradient(135deg, #218838, #1baa80);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
}

.calendar-toggle-btn .icon {
    transition: transform 0.3s;
}

.calendar-toggle-btn.active .icon {
    transform: rotate(180deg);
}

/* Calendar Modal */
.calendar-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.calendar-modal-overlay.active {
    display: flex;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.calendar-modal {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 450px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    overflow: hidden;
    animation: slideUp 0.4s ease;
}

@keyframes slideUp {
    from { 
        transform: translateY(30px);
        opacity: 0;
    }
    to { 
        transform: translateY(0);
        opacity: 1;
    }
}

.calendar-modal-header {
    background: linear-gradient(135deg, #004d99, #007BFF);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.calendar-modal-header h3 {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 600;
}

.calendar-close-btn {
    background: rgba(255,255,255,0.2);
    border: none;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    cursor: pointer;
    transition: background 0.3s;
}

.calendar-close-btn:hover {
    background: rgba(255,255,255,0.3);
}

.calendar-modal-body {
    padding: 25px;
}

/* Calendar Styles */
.calendar-container {
    background: white;
    border-radius: 12px;
    overflow: hidden;
}

.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.calendar-header h4 {
    color: #004d99;
    font-size: 1.2rem;
    margin: 0;
    font-weight: 600;
}

.calendar-nav {
    display: flex;
    gap: 10px;
    align-items: center;
}

.calendar-nav-btn {
    background: #e6f2ff;
    border: none;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #007BFF;
    transition: all 0.3s;
    font-size: 0.9rem;
}

.calendar-nav-btn:hover {
    background: #007BFF;
    color: white;
    transform: scale(1.1);
}

.calendar-today-btn {
    background: #28a745;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
}

.calendar-today-btn:hover {
    background: #218838;
}

.calendar-days {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 5px;
    margin-bottom: 15px;
}

.day-name {
    text-align: center;
    font-weight: 600;
    color: #666;
    font-size: 0.85rem;
    padding: 8px 5px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.calendar-dates {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 5px;
}

.calendar-date {
    text-align: center;
    padding: 12px 5px;
    border-radius: 8px;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.2s;
    font-weight: 500;
    position: relative;
}

.calendar-date:hover {
    background: #e6f2ff;
    transform: translateY(-2px);
}

.calendar-date.today {
    background: #007BFF;
    color: white;
    font-weight: bold;
    box-shadow: 0 3px 8px rgba(0, 123, 255, 0.3);
}

.calendar-date.other-month {
    color: #ccc;
    font-weight: normal;
}

.calendar-date.selected {
    background: #004d99;
    color: white;
    box-shadow: 0 3px 8px rgba(0, 77, 153, 0.3);
}

.calendar-date.has-event::after {
    content: '';
    position: absolute;
    bottom: 4px;
    left: 50%;
    transform: translateX(-50%);
    width: 4px;
    height: 4px;
    background: #28a745;
    border-radius: 50%;
}

/* Filter Section */
.filter-section {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
    border-left: 5px solid #28a745;
}

.filter-section h3 {
    color: #333;
    margin-bottom: 15px;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.desk-filter-form {
    display: flex;
    gap: 15px;
    align-items: center;
}

.desk-select {
    flex: 1;
    padding: 10px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    color: #333;
    background: #fff;
    transition: border-color 0.3s;
}

.desk-select:focus {
    outline: none;
    border-color: #007BFF;
}

.filter-btn {
    padding: 10px 20px;
    background: #007BFF;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-btn:hover {
    background: #0056b3;
}

.clear-filter {
    padding: 10px 20px;
    background: #6c757d;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    transition: background 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.clear-filter:hover {
    background: #545b62;
    color: white;
}

.filter-info {
    margin-top: 15px;
    padding: 10px 15px;
    background: #e7f3ff;
    border-radius: 6px;
    font-size: 14px;
    color: #004085;
    display: flex;
    align-items: center;
    gap: 10px;
}

.filter-info i {
    color: #007BFF;
}

/* Grid for Stats and Actions */
.grid-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 25px;
    margin-bottom: 25px;
}

/* Enhanced Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.enhanced-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    transition: transform 0.3s, box-shadow 0.3s;
    border-top: 4px solid #007BFF;
}

.enhanced-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.enhanced-card.dispatch { border-top-color: #007BFF; }
.enhanced-card.task { border-top-color: #28a745; }
.enhanced-card.sent { border-top-color: #ffc107; }
.enhanced-card.pending { border-top-color: #dc3545; }
.enhanced-card.today { border-top-color: #dd12e4ff; }

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.card-title h4 {
    font-size: 14px;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 5px;
}

.card-number {
    font-size: 32px;
    font-weight: 700;
    color: #004d99;
    line-height: 1;
}

.card-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    color: white;
}

.card-icon.dispatch { background: #007BFF; }
.card-icon.task { background: #28a745; }
.card-icon.sent { background: #ffc107; }
.card-icon.pending { background: #dc3545; }
.card-icon.today { background: #dd12e4ff; }

.card-footer {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #eee;
    font-size: 13px;
    color: #666;
}

.stat-change {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 15px;
    background: rgba(0, 123, 255, 0.1);
    color: #007BFF;
    font-weight: 600;
    font-size: 12px;
}

/* Navigation Shortcut Cards */
.nav-card {
    text-decoration: none;
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.2s, box-shadow 0.2s;
    border: 1px solid transparent;
}
.nav-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    border-color: #007BFF;
}
.nav-icon {
    width: 50px; height: 50px;
    background: #e6f2ff;
    color: #007BFF;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
}
.nav-text h4 { color: #333; margin-bottom: 5px; font-size: 18px; }
.nav-text p { color: #777; font-size: 13px; }

/* Section Titles */
.section-title {
    color: #333;
    margin: 30px 0 20px 0;
    font-size: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

footer{text-align:center;padding:12px;background: #004d99;color:#fff;margin-top:auto;font-size:12px}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Dashboards</h2>
    <ul>
        <li><a href="home.php" class="active">Home</a></li>
        <li><a href="task_dashboard.php">Task Letters Dashboard</a></li>
        <li><a href="sent_dashboard.php">Sent Letters Dashboard</a></li>
        <li><a href="all_links.php">Letter Linkage Report</a></li>
                
        <li><a href="user_analysis.php">User Analysis</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    
    <!-- Navbar -->
    <div class="navbar">
        <div class="logo">Letter Dispatching System</div>
        <ul>
            <li><a href="home.php">Home</a></li>
           
            <li><a href="#">Add Details ▾</a>
                
                <ul>
                    <li><a href="dispatch.php">Add Dispatch</a></li>
                    <li><a href="task_letters.php">Add Task Assignments</a></li>
                    <li><a href="report_out.php">Add Sent Letters</a></li>
                </ul>
            </li>
                   
            <li><a href="#">View Details ▾</a>
                <ul>
                    <li><a href="view_dispatch.php">View Dispatch</a></li>
                    <li><a href="task_letters.php">View Task Assignments</a></li>
                    <li><a href="report_out.php">View Sent Letters</a></li>
                </ul>                
                
            </li>
            <?php if ($role === 'admin'): ?>
            <li><a href="#">Admin Panel ▾</a>
                <ul>
                    <li><a href="add_user.php">Add User</a></li>
                    <li><a href="view_users.php">View Users</a></li>
                    <li><a href="add_agency.php">Add Agency</a></li>
                    <li><a href="view_agencies.php">View Agencies</a></li>
                </ul>
            </li>
                      
            <?php endif; ?>
        </ul>

        <div class="right-section">
            <div class="user-info">
                <button class="user-info-btn"><?= htmlspecialchars($username) ?> ⮟</button>
                <div class="user-info-dropdown">
                    <p><strong>Rank:</strong> <?= htmlspecialchars($rank) ?></p>
                    <p><strong>Unit:</strong> <?= htmlspecialchars($unit) ?></p>
                    <p><strong>Role:</strong> <?= ucfirst(htmlspecialchars($role)) ?></p>
                </div>
            </div>
            <form action="logout.php" method="post">
                <button class="logout-btn">Logout</button>
            </form>
        </div>
    </div>

    <!-- Content -->
    <div class="container">
        
        <!-- Welcome Section -->
        <div class="header-card">
            <div>
                <h2>Welcome, <?= htmlspecialchars($username) ?></h2>
                <p>Dashboard Overview & Quick Access</p>
            </div>
            <div class="dashboard-controls">
                <div class="time-display">
                    <i class="fas fa-clock"></i>
                    <span id="currentDate"><?= date("d M Y") ?></span>
                    <span id="currentTime"><?= date("H:i:s") ?></span>
                </div>
                <button class="calendar-toggle-btn" id="calendarToggle">
                    <i class="fas fa-calendar-alt icon"></i>
                    View Calendar
                </button>
            </div>
        </div>

        <!-- Calendar Modal -->
        <div class="calendar-modal-overlay" id="calendarModal">
            <div class="calendar-modal">
                <div class="calendar-modal-header">
                    <h3><i class="fas fa-calendar-alt"></i> Calendar</h3>
                    <button class="calendar-close-btn" id="closeCalendar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="calendar-modal-body">
                    <div class="calendar-container">
                        <div class="calendar-header">
                            <h4 id="calendarMonth"><?= date('F Y') ?></h4>
                            <div class="calendar-nav">
                                <button class="calendar-nav-btn" id="prevMonth">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button class="calendar-today-btn" id="todayBtn">Today</button>
                                <button class="calendar-nav-btn" id="nextMonth">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        <div class="calendar-days">
                            <div class="day-name">Sun</div>
                            <div class="day-name">Mon</div>
                            <div class="day-name">Tue</div>
                            <div class="day-name">Wed</div>
                            <div class="day-name">Thu</div>
                            <div class="day-name">Fri</div>
                            <div class="day-name">Sat</div>
                        </div>
                        <div class="calendar-dates" id="calendarDates">
                            <!-- Calendar dates will be generated by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Desk Filter Section -->
        <div class="filter-section">
            <h3><i class="fas fa-filter"></i> Filter by Desk</h3>
            <form method="GET" action="home.php" class="desk-filter-form">
                <select name="desk" class="desk-select">
                    <option value="all">-- All Desks --</option>
                    <?php foreach ($desks as $desk): ?>
                        <option value="<?= htmlspecialchars($desk) ?>" 
                            <?= ($selected_desk == $desk) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($desk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="filter-btn">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
                <?php if ($selected_desk): ?>
                    <a href="home.php" class="clear-filter">
                        <i class="fas fa-times"></i> Clear Filter
                    </a>
                <?php endif; ?>
            </form>
            
            <?php if ($selected_desk && $selected_desk !== 'all'): ?>
                <div class="filter-info">
                    <i class="fas fa-info-circle"></i>
                    Showing statistics for <strong><?= htmlspecialchars($selected_desk) ?></strong> desk
                </div>
            <?php endif; ?>
        </div>

        <!-- Enhanced Stats Grid -->
        <div class="stats-grid">
            <div class="enhanced-card dispatch">
                <div class="card-header">
                    <div class="card-title">
                        <h4>Total Dispatches</h4>
                        <div class="card-number"><?= number_format($total_dispatches) ?></div>
                    </div>
                    <div class="card-icon dispatch">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                </div>
                <div class="card-footer">
                    <span class="stat-change">
                        <i class="fas fa-arrow-up"></i>
                        <?= $monthly_dispatches_count ?> this month
                    </span>
                </div>
            </div>
            
            <div class="enhanced-card task">
                <div class="card-header">
                    <div class="card-title">
                        <h4>Task Letters</h4>
                        <div class="card-number"><?= number_format($total_tasks) ?></div>
                    </div>
                    <div class="card-icon task">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
                <div class="card-footer">
                    <span class="stat-change">
                        <i class="fas fa-arrow-up"></i>
                        <?= $monthly_tasks_count ?> this month
                    </span>
                </div>
            </div>
            
            <div class="enhanced-card sent">
                <div class="card-header">
                    <div class="card-title">
                        <h4>Sent Letters</h4>
                        <div class="card-number"><?= number_format($total_sent) ?></div>
                    </div>
                    <div class="card-icon sent">
                        <i class="fas fa-paperclip"></i>
                    </div>
                </div>
                <div class="card-footer">
                    <span>Track all outgoing letters</span>
                </div>
            </div>
            
            <div class="enhanced-card pending">
                <div class="card-header">
                    <div class="card-title">
                        <h4>Pending Tasks</h4>
                        <div class="card-number"><?= $pending_tasks ?></div>
                    </div>
                    <div class="card-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="card-footer">
                    <span>Awaiting completion</span>
                </div>
            </div>
            
            <div class="enhanced-card today">
                <div class="card-header">
                    <div class="card-title">
                        <h4>Today's Dispatches</h4>
                        <div class="card-number"><?= $today_dispatches ?></div>
                    </div>
                    <div class="card-icon today">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
                <div class="card-footer">
                    <span>Activity for today</span>
                </div>
            </div>
        </div>

        <!-- Navigation Shortcuts Row -->
        <h3 class="section-title"><i class="fas fa-bolt"></i> Quick Access</h3>
        <div class="grid-row">
            
            <!-- Go to Add Dispatch -->
            <a href="dispatch.php" class="nav-card">
                <div class="nav-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="nav-text">
                    <h4>New Dispatch</h4>
                    <p>Register a new outgoing letter.</p>
                </div>
            </a>

            <!-- Go to View Dispatch -->
            <a href="view_dispatch.php" class="nav-card">
                <div class="nav-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div class="nav-text">
                    <h4>Search Dispatch</h4>
                    <p>Find and view past records.</p>
                </div>
            </a>

            <!-- Go to Add Task -->
            <a href="task_letters.php" class="nav-card">
                <div class="nav-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="nav-text">
                    <h4>Create Task</h4>
                    <p>Assign tasks to agencies.</p>
                </div>
            </a>

            <!-- Go to Analytics -->
            <a href="dashboard_task.php" class="nav-card">
                <div class="nav-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="nav-text">
                    <h4>Task Dashboard</h4>
                    <p>View charts and analytics.</p>
                </div>
            </a>

        </div>
    </div>

    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>

<script>
// Update Current Time
function updateCurrentTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { 
        hour12: false,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    const dateString = now.toLocaleDateString('en-US', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
    
    document.getElementById('currentTime').textContent = timeString;
    document.getElementById('currentDate').textContent = dateString;
}

// Initialize time
updateCurrentTime();
setInterval(updateCurrentTime, 1000);

// Calendar Class
class Calendar {
    constructor() {
        this.currentDate = new Date();
        this.selectedDate = new Date();
        this.init();
    }
    
    init() {
        this.renderCalendar();
        this.bindEvents();
    }
    
    renderCalendar() {
        const year = this.currentDate.getFullYear();
        const month = this.currentDate.getMonth();
        
        // Update month title
        const monthNames = ["January", "February", "March", "April", "May", "June",
            "July", "August", "September", "October", "November", "December"];
        document.getElementById('calendarMonth').textContent = `${monthNames[month]} ${year}`;
        
        // Get first day of month and total days
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const totalDays = lastDay.getDate();
        const firstDayIndex = firstDay.getDay();
        
        // Clear previous dates
        const datesContainer = document.getElementById('calendarDates');
        datesContainer.innerHTML = '';
        
        // Previous month days
        const prevMonthLastDay = new Date(year, month, 0).getDate();
        for (let i = firstDayIndex - 1; i >= 0; i--) {
            const dateElement = document.createElement('div');
            dateElement.className = 'calendar-date other-month';
            dateElement.textContent = prevMonthLastDay - i;
            datesContainer.appendChild(dateElement);
        }
        
        // Current month days
        const today = new Date();
        for (let day = 1; day <= totalDays; day++) {
            const dateElement = document.createElement('div');
            dateElement.className = 'calendar-date';
            dateElement.textContent = day;
            
            // Check if today
            if (year === today.getFullYear() && 
                month === today.getMonth() && 
                day === today.getDate()) {
                dateElement.classList.add('today');
            }
            
            // Check if selected date
            if (year === this.selectedDate.getFullYear() && 
                month === this.selectedDate.getMonth() && 
                day === this.selectedDate.getDate()) {
                dateElement.classList.add('selected');
            }
            
            // Add click event
            dateElement.addEventListener('click', () => {
                this.selectedDate = new Date(year, month, day);
                this.renderCalendar();
                
                // Show selected date in a toast notification
                const selectedDateStr = this.selectedDate.toLocaleDateString('en-US', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
                showToast(`Selected: ${selectedDateStr}`);
            });
            
            datesContainer.appendChild(dateElement);
        }
        
        // Next month days
        const totalCells = 42; // 6 weeks * 7 days
        const nextMonthDays = totalCells - (firstDayIndex + totalDays);
        for (let day = 1; day <= nextMonthDays; day++) {
            const dateElement = document.createElement('div');
            dateElement.className = 'calendar-date other-month';
            dateElement.textContent = day;
            datesContainer.appendChild(dateElement);
        }
    }
    
    bindEvents() {
        document.getElementById('prevMonth').addEventListener('click', () => {
            this.currentDate.setMonth(this.currentDate.getMonth() - 1);
            this.renderCalendar();
        });
        
        document.getElementById('nextMonth').addEventListener('click', () => {
            this.currentDate.setMonth(this.currentDate.getMonth() + 1);
            this.renderCalendar();
        });
        
        document.getElementById('todayBtn').addEventListener('click', () => {
            this.currentDate = new Date();
            this.selectedDate = new Date();
            this.renderCalendar();
            showToast("Returned to today's date");
        });
    }
}

// Initialize calendar
const calendar = new Calendar();

// Calendar Modal Controls
const calendarModal = document.getElementById('calendarModal');
const calendarToggle = document.getElementById('calendarToggle');
const closeCalendar = document.getElementById('closeCalendar');

calendarToggle.addEventListener('click', () => {
    calendarModal.classList.add('active');
    calendarToggle.classList.add('active');
    document.body.style.overflow = 'hidden';
});

closeCalendar.addEventListener('click', () => {
    calendarModal.classList.remove('active');
    calendarToggle.classList.remove('active');
    document.body.style.overflow = 'auto';
});

// Close modal when clicking outside
calendarModal.addEventListener('click', (e) => {
    if (e.target === calendarModal) {
        calendarModal.classList.remove('active');
        calendarToggle.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
});

// Close modal with Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && calendarModal.classList.contains('active')) {
        calendarModal.classList.remove('active');
        calendarToggle.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
});

// Toast Notification
function showToast(message) {
    // Remove existing toast
    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }
    
    // Create new toast
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-calendar-check"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close"><i class="fas fa-times"></i></button>
    `;
    
    // Add styles for toast
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        gap: 12px;
        z-index: 10000;
        animation: slideInRight 0.3s ease;
        border-left: 4px solid #28a745;
    `;
    
    document.body.appendChild(toast);
    
    // Add close functionality
    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.remove();
    });
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 3000);
}

// Add CSS animation for toast
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .toast-content {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .toast-content i {
        color: #28a745;
        font-size: 18px;
    }
    
    .toast-close {
        background: none;
        border: none;
        color: #666;
        cursor: pointer;
        padding: 5px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .toast-close:hover {
        color: #333;
    }
`;
document.head.appendChild(style);

// Simple animations for stats cards
document.addEventListener('DOMContentLoaded', function() {
    // Animate stats cards on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe enhanced cards
    document.querySelectorAll('.enhanced-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(card);
    });
    
    // Auto-refresh dashboard every 2 minutes
    setTimeout(() => {
        window.location.reload();
    }, 120000);
});
</script>
</body>
</html>