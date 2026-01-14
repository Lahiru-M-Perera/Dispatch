<?php
require "config.php";
checkLogin();
requireAdmin();

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM agency WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: view_agencies.php?msg=deleted");
    exit;
}

// Fetch all agencies
$result = $conn->query("SELECT id, agency_name FROM agency ORDER BY id DESC");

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
<title>View Agencies - Letter Dispatching System</title>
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
    border-left: 5px solid #dc3545;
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

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

/* Table Styling */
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
}

.data-table tbody tr {
    border-bottom: 1px solid #f0f0f0;
    transition: background 0.3s;
}

.data-table tbody tr:hover {
    background: #f8f9fa;
}

.data-table td {
    padding: 15px;
    color: #555;
    font-size: 14px;
}

.data-table .id-col {
    font-weight: 600;
    color: #007BFF;
}

.data-table .agency-col {
    font-weight: 500;
}

/* Action Buttons in Table */
.action-btns {
    display: flex;
    gap: 10px;
}

.btn-edit {
    background: #28a745;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: background 0.3s;
}

.btn-edit:hover {
    background: #218838;
    color: white;
}

.btn-delete {
    background: #dc3545;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: background 0.3s;
}

.btn-delete:hover {
    background: #c82333;
    color: white;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.empty-state i {
    font-size: 48px;
    color: #ddd;
    margin-bottom: 15px;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #999;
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
                <h2>Manage Agencies</h2>
                <p>View, edit, or delete agency records</p>
            </div>
            <div class="action-buttons">
                <a href="add_agency.php" class="btn-primary">
                    <i class="fas fa-plus-circle"></i> Add New Agency
                </a>
                <a href="home.php" class="btn-secondary">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php 
                    if ($_GET['msg'] === 'deleted') echo "Agency deleted successfully.";
                    if ($_GET['msg'] === 'updated') echo "Agency updated successfully.";
                    if ($_GET['msg'] === 'added') echo "Agency added successfully.";
                ?>
            </div>
        <?php endif; ?>

        <!-- Agencies Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Agency Name</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="id-col"><?= htmlspecialchars($row['id']) ?></td>
                                    <td class="agency-col"><?= htmlspecialchars($row['agency_name']) ?></td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="edit_agency.php?id=<?= $row['id'] ?>" class="btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="view_agencies.php?delete=<?= $row['id'] ?>" 
                                               class="btn-delete" 
                                               onclick="return confirm('Are you sure you want to delete this agency? This action cannot be undone.');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">
                                    <div class="empty-state">
                                        <i class="fas fa-building"></i>
                                        <h3>No Agencies Found</h3>
                                        <p>Get started by adding your first agency.</p>
                                        <a href="add_agency.php" class="btn-primary" style="margin-top: 15px;">
                                            <i class="fas fa-plus-circle"></i> Add Agency
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Statistics Footer -->
        <div style="margin-top: 20px; text-align: center; color: #666; font-size: 13px;">
            <i class="fas fa-info-circle"></i> Total Agencies: <?= $result->num_rows ?>
        </div>
    </div>

    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>

<script>
// Simple animations for table rows
document.addEventListener('DOMContentLoaded', function() {
    // Animate table rows on load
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

    // Confirm delete with enhanced dialog
    document.querySelectorAll('.btn-delete').forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this agency? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // Add hover effect to table rows
    const tableRows = document.querySelectorAll('.data-table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(5px)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });
});
</script>
</body>
</html>