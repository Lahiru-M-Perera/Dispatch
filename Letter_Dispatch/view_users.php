<?php
require "config.php";
checkLogin();
requireAdmin();

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: view_users.php?msg=deleted");
    exit;
}

// Desk filter
$desk_filter = $_GET['desk'] ?? '';
$query = "SELECT id, service_number, rank, name_with_initial, unit, desk, desk_number, username, role FROM users";
if ($desk_filter !== '') {
    $query .= " WHERE desk = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $desk_filter);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $query .= " ORDER BY id DESC";
    $result = $conn->query($query);
}

// Get all desks for filter dropdown
$desks_query = $conn->query("SELECT DISTINCT desk FROM users WHERE desk IS NOT NULL AND desk != '' ORDER BY desk ASC");
$desks = [];
if ($desks_query) {
    while ($row = $desks_query->fetch_assoc()) {
        $desks[] = $row['desk'];
    }
}

// Get user info for navbar
$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';
$rank = $_SESSION['rank'] ?? '-';
$unit = $_SESSION['unit'] ?? '-';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Users - Letter Dispatching System</title>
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

/* --- CONTENT --- */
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

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 15px;
    align-items: center;
}

.btn-primary {
    background: #007BFF;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.btn-primary:hover {
    background: #0056b3;
    color: white;
}

.btn-secondary {
    background: #6c757d;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.btn-secondary:hover {
    background: #545b62;
    color: white;
}

.btn-success {
    background: #28a745;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.btn-success:hover {
    background: #218838;
    color: white;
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

/* Message Alert */
.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

/* Table Container */
.table-container {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow: hidden;
    margin-top: 20px;
}

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: linear-gradient(135deg, #004d99, #007BFF);
    color: white;
}

.data-table th {
    padding: 15px;
    text-align: left;
    font-weight: 600;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
}

.data-table tbody tr {
    border-bottom: 1px solid #f0f0f0;
    transition: all 0.3s;
}

.data-table tbody tr:hover {
    background: #f8f9fa;
    transform: translateX(5px);
}

.data-table td {
    padding: 12px 15px;
    color: #555;
    font-size: 14px;
    vertical-align: middle;
}

.data-table .id-col {
    font-weight: 600;
    color: #007BFF;
}

/* Role Badges */
.role-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.role-badge.admin {
    background: linear-gradient(135deg, #dc3545, #c82333);
    color: white;
}

.role-badge.user {
    background: linear-gradient(135deg, #007BFF, #0056b3);
    color: white;
}

.role-badge.operator {
    background: linear-gradient(135deg, #28a745, #218838);
    color: white;
}

/* Action Buttons in Table */
.action-btns {
    display: flex;
    gap: 8px;
}

.btn-edit {
    background: #28a745;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s;
    white-space: nowrap;
}

.btn-edit:hover {
    background: #218838;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 3px 8px rgba(40, 167, 69, 0.2);
}

.btn-delete {
    background: #dc3545;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s;
    white-space: nowrap;
}

.btn-delete:hover {
    background: #c82333;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 3px 8px rgba(220, 53, 69, 0.2);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #666;
}

.empty-state i {
    font-size: 64px;
    color: #ddd;
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #999;
    font-size: 18px;
}

.empty-state p {
    color: #aaa;
    margin-bottom: 20px;
}

/* User Stats */
.user-stats {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.stat-card {
    background: #fff;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 200px;
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: white;
}

.stat-icon.total { background: #007BFF; }
.stat-icon.admin { background: #dc3545; }
.stat-icon.user { background: #28a745; }
.stat-icon.desk { background: #ffc107; }

.stat-info h4 {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-number {
    font-size: 24px;
    font-weight: 700;
    color: #004d99;
    line-height: 1;
}

/* Footer */
footer{text-align:center;padding:12px;background: #004d99;color:#fff;margin-top:auto;font-size:12px}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Dashboards</h2>
    <ul>
        <li><a href="home.php">Home</a></li>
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

        
    </div>

    <!-- Content -->
    <div class="container">
        
        <!-- Header Section -->
        <div class="header-card">
            <div>
                <h2>Manage Users</h2>
                <p>View, edit, or delete user accounts</p>
            </div>
            <div class="action-buttons">
                <a href="add_user.php" class="btn-success">
                    <i class="fas fa-user-plus"></i> Add New User
                </a>
                <a href="home.php" class="btn-secondary">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>

        <!-- Success Message -->
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                User deleted successfully.
            </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="filter-section">
            <h3><i class="fas fa-filter"></i> Filter by Desk</h3>
            <form method="GET" action="view_users.php" class="desk-filter-form">
                <select name="desk" class="desk-select">
                    <option value="">-- All Desks --</option>
                    <?php foreach ($desks as $desk): ?>
                        <option value="<?= htmlspecialchars($desk) ?>" 
                            <?= ($desk_filter == $desk) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($desk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="filter-btn">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
                <?php if ($desk_filter): ?>
                    <a href="view_users.php" class="clear-filter">
                        <i class="fas fa-times"></i> Clear Filter
                    </a>
                <?php endif; ?>
            </form>
            
            <?php if ($desk_filter): ?>
                <div class="filter-info">
                    <i class="fas fa-info-circle"></i>
                    Showing users from <strong><?= htmlspecialchars($desk_filter) ?></strong> desk
                </div>
            <?php endif; ?>
        </div>

        <!-- User Statistics -->
        <?php
        // Get user statistics
        $total_users = $result->num_rows;
        $total_result = $conn->query("SELECT COUNT(*) as count FROM users");
        $total_users_all = $total_result ? $total_result->fetch_assoc()['count'] : 0;
        
        $admin_result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
        $admin_count = $admin_result ? $admin_result->fetch_assoc()['count'] : 0;
        
        $user_result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
        $user_count = $user_result ? $user_result->fetch_assoc()['count'] : 0;
        ?>
        
        <div class="user-stats">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h4>Total Users</h4>
                    <div class="stat-number"><?= $total_users_all ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon admin">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info">
                    <h4>Administrators</h4>
                    <div class="stat-number"><?= $admin_count ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon user">
                    <i class="fas fa-user"></i>
                </div>
                <div class="stat-info">
                    <h4>Regular Users</h4>
                    <div class="stat-number"><?= $user_count ?></div>
                </div>
            </div>
            
            <?php if ($desk_filter): ?>
            <div class="stat-card">
                <div class="stat-icon desk">
                    <i class="fas fa-desktop"></i>
                </div>
                <div class="stat-info">
                    <h4>Filtered Users</h4>
                    <div class="stat-number"><?= $total_users ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Users Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Service No.</th>
                            <th>Rank</th>
                            <th>Name</th>
                            <th>Unit</th>
                            <th>Desk</th>
                            <th>Desk No.</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_users > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="id-col"><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['service_number']) ?></td>
                                    <td><?= htmlspecialchars($row['rank']) ?></td>
                                    <td><?= htmlspecialchars($row['name_with_initial']) ?></td>
                                    <td><?= htmlspecialchars($row['unit']) ?></td>
                                    <td><?= htmlspecialchars($row['desk']) ?></td>
                                    <td><?= htmlspecialchars($row['desk_number']) ?></td>
                                    <td><strong><?= htmlspecialchars($row['username']) ?></strong></td>
                                    <td>
                                        <span class="role-badge <?= htmlspecialchars($row['role']) ?>">
                                            <?= ucfirst(htmlspecialchars($row['role'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="edit_user.php?id=<?= $row['id'] ?>" class="btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="view_users.php?delete=<?= $row['id'] ?>" 
                                               class="btn-delete" 
                                               onclick="return confirmDelete('<?= htmlspecialchars($row['name_with_initial']) ?>');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10">
                                    <div class="empty-state">
                                        <i class="fas fa-user-slash"></i>
                                        <h3>No Users Found</h3>
                                        <?php if ($desk_filter): ?>
                                            <p>No users found for the selected desk. Try a different filter or clear the filter to see all users.</p>
                                            <a href="view_users.php" class="btn-primary" style="margin-top: 15px;">
                                                <i class="fas fa-times"></i> Clear Filter
                                            </a>
                                        <?php else: ?>
                                            <p>No users registered in the system yet. Get started by adding your first user.</p>
                                            <a href="add_user.php" class="btn-success" style="margin-top: 15px;">
                                                <i class="fas fa-user-plus"></i> Add User
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Table Footer Info -->
        <div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; color: #666; font-size: 13px;">
            <div>
                <i class="fas fa-info-circle"></i>
                Showing <?= $total_users ?> user<?= $total_users != 1 ? 's' : '' ?>
                <?= $desk_filter ? "from <strong>" . htmlspecialchars($desk_filter) . "</strong> desk" : "in total" ?>
            </div>
            <div>
                <a href="#" onclick="window.print()" class="btn-secondary" style="padding: 8px 15px; font-size: 12px;">
                    <i class="fas fa-print"></i> Print List
                </a>
            </div>
        </div>
    </div>

    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>

<script>
// Enhanced delete confirmation
function confirmDelete(userName) {
    return confirm(`Are you sure you want to delete user "${userName}"?\n\nThis action cannot be undone and will permanently remove the user from the system.`);
}

// Animate table rows on load
document.addEventListener('DOMContentLoaded', function() {
    // Animate table rows
    const rows = document.querySelectorAll('.data-table tbody tr');
    rows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateX(20px)';
        row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        
        setTimeout(() => {
            row.style.opacity = '1';
            row.style.transform = 'translateX(0)';
        }, index * 50);
    });

    // Add animation to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 + (index * 100));
    });

    // Auto-focus filter select if filter is active
    <?php if ($desk_filter): ?>
        const deskSelect = document.querySelector('.desk-select');
        if (deskSelect) {
            deskSelect.focus();
        }
    <?php endif; ?>

    // Add tooltip to buttons
    const editButtons = document.querySelectorAll('.btn-edit');
    const deleteButtons = document.querySelectorAll('.btn-delete');
    
    editButtons.forEach(btn => {
        btn.title = 'Edit this user';
    });
    
    deleteButtons.forEach(btn => {
        btn.title = 'Delete this user';
    });
});

// Export functionality (basic)
function exportToCSV() {
    // This is a basic implementation - you might want to enhance it
    alert('CSV export functionality would be implemented here.\nFor now, use the Print function.');
}
</script>
</body>
</html>