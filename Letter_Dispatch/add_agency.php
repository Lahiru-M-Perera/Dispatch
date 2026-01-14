<?php
require "config.php";
checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';
$rank = $_SESSION['rank'] ?? '-';
$unit = $_SESSION['unit'] ?? '-';

// Check if user is admin
if ($role !== 'admin') {
    header("Location: home.php");
    exit();
}

$message = "";

// Handle agency insert
if (isset($_POST['add_agency'])) {
    $agency_name = trim($_POST['agency_name']);

    if ($agency_name === '') {
        $message = "❌ Please enter the agency name.";
    } else {
        $stmt = $conn->prepare("INSERT INTO agency (agency_name) VALUES (?)");
        $stmt->bind_param("s", $agency_name);
        if ($stmt->execute()) {
            $message = "✅ Agency added successfully!";
            // Clear the form after successful submission
            $_POST['agency_name'] = '';
        } else {
            $message = "❌ Error: " . $conn->error;
        }
        $stmt->close();
    }
}

// Get list of existing agencies for reference
$existing_agencies = [];
$agencies_query = $conn->query("SELECT agency_name FROM agency ORDER BY agency_name ASC");
if ($agencies_query) {
    while ($row = $agencies_query->fetch_assoc()) {
        $existing_agencies[] = $row['agency_name'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Agency - Letter Dispatching System</title>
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

/* --- NAVBAR --- */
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

/* --- MAIN CONTENT --- */
.container { padding: 30px; }

/* Header Card */
.header-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
    border-left: 5px solid #007BFF;
}
.header-card h2 { 
    margin-bottom: 5px; 
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
}
.header-card p { 
    color: #666;
    font-size: 14px;
}

/* Message Alert */
.message-alert {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 500;
}

.message-alert.error {
    background: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}

/* Form Container */
.form-container {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
    font-size: 14px;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    color: #333;
    transition: border-color 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: #007BFF;
    box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
}

.form-help {
    font-size: 12px;
    color: #666;
    margin-top: 5px;
    font-style: italic;
}

/* Button Styles */
.btn-primary {
    background: #007BFF;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary:hover {
    background: #0056b3;
}

.btn-secondary {
    background: #6c757d;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
    font-size: 14px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-secondary:hover {
    background: #545b62;
    color: white;
    text-decoration: none;
}

.button-group {
    display: flex;
    gap: 15px;
    margin-top: 20px;
}

/* Existing Agencies Card */
.info-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
    border-left: 5px solid #28a745;
}

.info-card h3 {
    color: #333;
    margin-bottom: 15px;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.agency-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 10px;
    margin-top: 15px;
}

.agency-item {
    background: #f8f9fa;
    padding: 10px 15px;
    border-radius: 6px;
    font-size: 13px;
    color: #333;
    border: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    gap: 8px;
}

.agency-item i {
    color: #28a745;
    font-size: 12px;
}

.empty-message {
    color: #666;
    font-style: italic;
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 6px;
    border: 1px dashed #dee2e6;
}

/* Form Instructions */
.form-instructions {
    background: #e7f3ff;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #007BFF;
}

.form-instructions h4 {
    color: #004085;
    margin-bottom: 8px;
    font-size: 14px;
}

.form-instructions ul {
    margin-left: 20px;
    color: #004085;
    font-size: 13px;
}

.form-instructions li {
    margin-bottom: 5px;
}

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
                    <li><a href="add_agency.php" class="active">Add Agency</a></li>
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
            <h2><i class="fas fa-building"></i> Add New Agency</h2>
            <p>Add new agencies to the system for task assignments and tracking</p>
        </div>

        <!-- Message Alert -->
        <?php if ($message): ?>
        <div class="message-alert <?= strpos($message, '❌') !== false ? 'error' : '' ?>">
            <i class="fas <?= strpos($message, '❌') !== false ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <!-- Form Instructions -->
        <div class="form-instructions">
            <h4><i class="fas fa-info-circle"></i> Instructions:</h4>
            <ul>
                <li>Enter the full name of the agency</li>
                <li>Agency names should be unique</li>
                <li>Use clear and consistent naming conventions</li>
                <li>Agencies will appear in task assignment dropdowns</li>
            </ul>
        </div>

        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="agency_name"><i class="fas fa-building"></i> Agency Name *</label>
                    <input 
                        type="text" 
                        id="agency_name" 
                        name="agency_name" 
                        class="form-control" 
                        placeholder="Enter Agency Name (e.g., 1 MIC, NID, MOD, etc.)" 
                        required 
                        value="<?= isset($_POST['agency_name']) ? htmlspecialchars($_POST['agency_name']) : '' ?>"
                    >
                    <p class="form-help">Enter the official name of the agency. This name will be used in Dispatch Letters,Task Assignments and Sent Reports Pages.</p>
                </div>

                <div class="button-group">
                    <button type="submit" name="add_agency" class="btn-primary">
                        <i class="fas fa-plus-circle"></i> Add Agency
                    </button>
                    <a href="view_agencies.php" class="btn-secondary">
                        <i class="fas fa-eye"></i> View All Agencies
                    </a>
                    <a href="home.php" class="btn-secondary">
                        <i class="fas fa-home"></i> Back to Home
                    </a>
                </div>
            </form>
        </div>

        <!-- Existing Agencies -->
        <div class="info-card">
            <h3><i class="fas fa-list"></i> Existing Agencies (<?= count($existing_agencies) ?>)</h3>
            <?php if (!empty($existing_agencies)): ?>
                <div class="agency-list">
                    <?php foreach ($existing_agencies as $agency): ?>
                        <div class="agency-item">
                            <i class="fas fa-check-circle"></i>
                            <?= htmlspecialchars($agency) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-message">
                    <i class="fas fa-info-circle"></i> No agencies found in the system.
                </div>
            <?php endif; ?>
        </div>

    </div>

    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>

<script>
// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const agencyInput = document.getElementById('agency_name');
    
    form.addEventListener('submit', function(e) {
        const agencyName = agencyInput.value.trim();
        
        if (agencyName === '') {
            e.preventDefault();
            alert('Please enter an agency name.');
            agencyInput.focus();
            return false;
        }
        
        // Check if agency name is too short
        if (agencyName.length < 2) {
            e.preventDefault();
            alert('Agency name should be at least 2 characters long.');
            agencyInput.focus();
            return false;
        }
        
        // Check for special characters (optional)
        const specialChars = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]+/;
        if (specialChars.test(agencyName)) {
            if (!confirm('Agency name contains special characters. Are you sure you want to proceed?')) {
                e.preventDefault();
                agencyInput.focus();
                return false;
            }
        }
    });
    
    // Auto-focus on agency input when page loads
    agencyInput.focus();
    
    // Clear success message after 5 seconds
    const successMessage = document.querySelector('.message-alert:not(.error)');
    if (successMessage) {
        setTimeout(function() {
            successMessage.style.opacity = '0';
            successMessage.style.transition = 'opacity 0.5s';
            setTimeout(function() {
                successMessage.style.display = 'none';
            }, 500);
        }, 5000);
    }
});
</script>
</body>
</html>