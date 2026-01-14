<?php
require "config.php";
checkLogin();
requireAdmin();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch existing agency
$stmt = $conn->prepare("SELECT * FROM agency WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$agency = $result->fetch_assoc();

if (!$agency) {
    die("Agency not found.");
}

// Update agency name
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['agency_name']);
    if (!empty($name)) {
        $update = $conn->prepare("UPDATE agency SET agency_name=? WHERE id=?");
        $update->bind_param("si", $name, $id);
        $update->execute();
        header("Location: view_agencies.php?msg=updated");
        exit;
    } else {
        $error = "Agency name cannot be empty.";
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
<title>Edit Agency - Letter Dispatching System</title>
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
    border-left: 5px solid #28a745;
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

.btn-primary:hover {
    background: #218838;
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

.btn-back {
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

.btn-back:hover {
    background: #0056b3;
    color: white;
}

/* Form Container */
.form-container {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    padding: 30px;
    margin-top: 20px;
}

/* Form Styling */
.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #555;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-group label i {
    color: #007BFF;
    font-size: 16px;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    color: #333;
    background: #fff;
    transition: all 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: #007BFF;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

.form-control::placeholder {
    color: #999;
}

/* Error Messages */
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

.alert-info {
    background: #e7f3ff;
    color: #004085;
    border-left: 4px solid #007BFF;
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.btn-submit {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 15px;
    box-shadow: 0 4px 10px rgba(40, 167, 69, 0.2);
}

.btn-submit:hover {
    background: linear-gradient(135deg, #218838, #1baa80);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
}

.btn-cancel {
    background: #6c757d;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 15px;
}

.btn-cancel:hover {
    background: #545b62;
    color: white;
}

/* Agency Info Card */
.info-card {
    background: #e7f3ff;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 25px;
    border-left: 4px solid #007BFF;
}

.info-item {
    display: flex;
    margin-bottom: 10px;
    font-size: 14px;
}

.info-label {
    font-weight: 600;
    color: #004d99;
    min-width: 100px;
}

.info-value {
    color: #333;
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
                <h2>Edit Agency</h2>
                <p>Update agency information</p>
            </div>
            <div class="action-buttons">
                <a href="view_agencies.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Agencies
                </a>
            </div>
        </div>

        <!-- Agency Information -->
        <div class="info-card">
            <div class="info-item">
                <div class="info-label">Agency ID:</div>
                <div class="info-value"><?= htmlspecialchars($agency['id']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Current Name:</div>
                <div class="info-value"><?= htmlspecialchars($agency['agency_name']) ?></div>
            </div>
        </div>

        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Edit Form -->
        <div class="form-container">
            <form method="POST" id="editAgencyForm">
                <div class="form-group">
                    <label for="agency_name">
                        <i class="fas fa-building"></i>
                        Agency Name
                    </label>
                    <input type="text" 
                           id="agency_name" 
                           name="agency_name" 
                           class="form-control" 
                           value="<?= htmlspecialchars($agency['agency_name']) ?>" 
                           required
                           placeholder="Enter agency name"
                           autofocus>
                    <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                        Enter the updated name for this agency
                    </small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Update Agency
                    </button>
                    <a href="view_agencies.php" class="btn-cancel">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Important Notice -->
        <div class="alert alert-info" style="margin-top: 20px;">
            <i class="fas fa-info-circle"></i>
            <strong>Note:</strong> Updating an agency name will affect all records associated with this agency.
            Please ensure the new name is accurate.
        </div>
    </div>

    <footer>© <?= date("Y") ?> Letter Dispatching System. All Rights Reserved.</footer>
</div>

<script>
// Form validation and enhancements
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editAgencyForm');
    const agencyNameInput = document.getElementById('agency_name');
    
    // Auto-select text on focus
    agencyNameInput.addEventListener('focus', function() {
        this.select();
    });
    
    // Form submission validation
    form.addEventListener('submit', function(e) {
        const agencyName = agencyNameInput.value.trim();
        
        if (!agencyName) {
            e.preventDefault();
            showAlert('Agency name cannot be empty!', 'danger');
            agencyNameInput.focus();
            return;
        }
        
        if (agencyName.length < 2) {
            e.preventDefault();
            showAlert('Agency name must be at least 2 characters long!', 'danger');
            agencyNameInput.focus();
            return;
        }
        
        // Show loading effect
        const submitBtn = form.querySelector('.btn-submit');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
        submitBtn.disabled = true;
        
        // Re-enable button after 3 seconds (in case form submission fails)
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 3000);
    });
    
    // Show alert function
    function showAlert(message, type) {
        // Remove existing alerts
        const existingAlert = document.querySelector('.dynamic-alert');
        if (existingAlert) {
            existingAlert.remove();
        }
        
        // Create alert
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} dynamic-alert`;
        alertDiv.innerHTML = `
            <i class="fas ${type === 'danger' ? 'fa-exclamation-triangle' : 'fa-check-circle'}"></i>
            ${message}
        `;
        
        // Add styles for dynamic alert
        alertDiv.style.animation = 'slideDown 0.3s ease';
        alertDiv.style.marginBottom = '20px';
        
        // Insert after form container
        const formContainer = document.querySelector('.form-container');
        formContainer.parentNode.insertBefore(alertDiv, formContainer);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.style.opacity = '0';
                alertDiv.style.transform = 'translateY(-10px)';
                alertDiv.style.transition = 'all 0.3s ease';
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 300);
            }
        }, 5000);
    }
    
    // Add animation to form
    const formContainer = document.querySelector('.form-container');
    formContainer.style.opacity = '0';
    formContainer.style.transform = 'translateY(20px)';
    formContainer.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    
    setTimeout(() => {
        formContainer.style.opacity = '1';
        formContainer.style.transform = 'translateY(0)';
    }, 100);
    
    // Add CSS animation for slideDown
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    `;
    document.head.appendChild(style);
});
</script>
</body>
</html>