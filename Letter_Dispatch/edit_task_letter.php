<?php
require "config.php";

// Ensure session is started if not already in config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role     = $_SESSION['role'] ?? 'user';
$rank     = $_SESSION['rank'] ?? '-';
$unit     = $_SESSION['unit'] ?? '-';

// Initialize messages and data
$message = "";
$error   = "";
$task_id = $_GET['id'] ?? null; // Get ID from URL

/* -------------------- VALIDATE TASK ID -------------------- */
if (!$task_id || !is_numeric($task_id)) {
    die("Invalid Task ID provided.");
}

/* -------------------- FETCH AGENCIES -------------------- */
$agencies_all = [];
$res = $conn->query("SELECT id, agency_name FROM agency ORDER BY agency_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $agencies_all[$row['id']] = $row['agency_name'];
    }
}

/* -------------------- FETCH EXISTING TASK LETTER DATA -------------------- */
$task_data = [];
$stmt = $conn->prepare("SELECT * FROM task_letters WHERE id = ?");
$stmt->bind_param("i", $task_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Task Letter not found.");
}
$task_data = $result->fetch_assoc();
$stmt->close();

// Separate the assigned agency IDs for selection in the form
$current_ag_ids = explode(",", $task_data['assigned_agencies']);


/* -------------------- HANDLE FORM SUBMISSION (UPDATE) -------------------- */
if (isset($_POST['submit'])) {
    // 1. Sanitize and retrieve POST data
    $letter_ref     = trim($_POST['letter_ref']);
    $letter_date    = $_POST['letter_date'];
    $request_date   = !empty($_POST['request_date']) ? $_POST['request_date'] : date("Y-m-d");
    $title          = trim($_POST['Title']);
    $description    = trim($_POST['description']);
    $status         = $_POST['status'] ?? $task_data['status']; // Allow status to be updated

    /* ---- Agencies Handling ---- */
    $ag_ids = isset($_POST['assigned_agencies']) && is_array($_POST['assigned_agencies'])
              ? $_POST['assigned_agencies']
              : [];
    $assigned_agencies = implode(",", $ag_ids);

    /* ---- File Upload Logic (Update/Replace) ---- */
    $file_path = $task_data['file_path']; // Keep existing path by default
    $uploadOk = true;

    if (!empty($_FILES['letter_file']['name'])) {
        $upload_dir = "uploads/task_letters/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $file_name = basename($_FILES["letter_file"]["name"]);
        // Ensure unique file name on upload
        $target_file = $upload_dir . time() . "_" . preg_replace("/[^A-Za-z0-9_.]/", "", $file_name);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // 1. Check File Size (Limit to 10MB)
        if ($_FILES["letter_file"]["size"] > 10000000) {
            $error = "Error: File is too large (Max 10MB).";
            $uploadOk = false;
        }

        // 2. Allow specific file formats only (Security Fix)
        $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        if (!in_array($imageFileType, $allowed_extensions)) {
            $error = "Error: Only PDF, DOC, DOCX, JPG & PNG files are allowed.";
            $uploadOk = false;
        }

        if ($uploadOk) {
            if (move_uploaded_file($_FILES["letter_file"]["tmp_name"], $target_file)) {
                // Delete old file if a new one is uploaded and an old one existed
                if ($task_data['file_path'] && file_exists($task_data['file_path'])) {
                    unlink($task_data['file_path']);
                }
                $file_path = $target_file;
            } else {
                $error = "Error: Failed to upload new file.";
            }
        }
    }

    // Only update if no upload errors
    if (empty($error)) {
        $stmt = $conn->prepare("
            UPDATE task_letters
            SET letter_ref = ?, letter_date = ?, request_date = ?, Title = ?, description = ?, assigned_agencies = ?, file_path = ?, status = ?
            WHERE id = ?
        ");

        // The 's' types match the order of columns being updated
        $stmt->bind_param(
            "ssssssssi",
            $letter_ref,
            $letter_date,
            $request_date,
            $title,
            $description,
            $assigned_agencies,
            $file_path,
            $status,
            $task_id
        );

        if ($stmt->execute()) {
            // Redirect back to view page with success message
            header("Location: task_letters.php?success_update=1");
            exit();
        } else {
            $error = "SQL Error: " . $stmt->error;
        }
        $stmt->close();

        // Re-fetch data to reflect non-redirect updates (e.g., if error occurred but values are retained)
        $task_data['letter_ref'] = $letter_ref;
        // ... (Update other $task_data variables if needed, though a redirect is typical)
    }
    // If there was an error, the page will reload with the error,
    // and the form will be pre-filled with the original $task_data.
}

/* -------------------- SUCCESS MESSAGE -------------------- */
if (isset($_GET['success_update'])) {
    $message = "✅ Task Letter updated successfully!";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Task Letter #<?= $task_id ?> - Letter Dispatch System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* -------------------- GENERAL -------------------- */
*{margin:0;padding:0;box-sizing:border-box;font-family:'Roboto',sans-serif;}
body{background:linear-gradient(135deg,#6dd5ed,#2193b0);min-height:100vh;color:#333;padding-bottom:50px;}

/* -------------------- NAVBAR -------------------- */
.navbar{background:#004d99;padding:12px 40px;color:#fff;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 10px rgba(0,0,0,0.3);position:sticky;top:0;z-index:100;}
.navbar .logo{font-size:1.5rem;font-weight:700;}
.navbar ul{display:flex;gap:20px;list-style:none;}
.navbar a{color:#fff;text-decoration:none;font-size:14px;padding:8px 14px;border-radius:8px;}
.navbar a:hover{background:#0066cc;}
.navbar li{position:relative;}
.navbar li ul{display:none;position:absolute;background:#004d99;top:30px;left:0;border-radius:8px;padding:8px 0;min-width: 160px;}
.navbar li:hover ul{display:block;}
.navbar li ul li a{display:block;padding:10px 15px;font-size:13px;}

.user-info{position:relative;}
.user-info-btn{background:#007bff;border:none;padding:8px 12px;color:white;border-radius:6px;cursor:pointer;}
.user-info:hover .user-info-dropdown{display:block;}
.user-info-dropdown{display:none;position:absolute;right:0;top:40px;background:white;color:#333;padding:12px;border-radius:8px;min-width:200px;box-shadow:0 4px 10px rgba(0,0,0,0.3);z-index: 101;}
.logout-btn{background:#e63946;padding:8px 14px;border-radius:6px;color:#fff;border:none;cursor:pointer;}

/* -------------------- FORM -------------------- */
.container{width:90%;max-width:1200px;margin:30px auto;}
.form-container{background:#fff;padding:25px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,0.2);}
form{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
label {font-weight: 500; font-size: 14px; display: block; margin-bottom: 5px;}
input, select, textarea {width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px;}
textarea{grid-column:span 2; height: 80px; resize: vertical;}
button[type=submit]{grid-column:span 2;background:#3498db;padding:12px;border:none;color:white;border-radius:8px;font-size: 16px; cursor: pointer; transition: 0.3s;}
button[type=submit]:hover{background:#2980b9;}

.alert {padding: 15px; margin-bottom: 20px; border-radius: 6px; text-align: center; font-weight: bold;}
.alert-success {background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb;}
.alert-danger {background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;}

/* Additional styles for existing file link */
.file-info { margin-top: 10px; font-size: 13px; }
.file-info a { color: #007bff; text-decoration: none; }
</style>
</head>
<body>

<div class="navbar">
    <div class="logo">Letter Dispatching System</div>
    <ul>
        <li><a href="home.php">Home</a></li>
        <li>
            <a href="#">Dispatch ▾</a>
            <ul>
                <li><a href="dispatch.php">Add Dispatch</a></li>
                <li><a href="view_dispatch.php">View Dispatch</a></li>
            </ul>
        </li>
        <li>
            <a href="#">Task Letter ▾</a>
            <ul>
                <li><a href="task_letters.php">Add Task</a></li>
            </ul>
        </li>
        <?php if ($role === 'admin'): ?>
        <li>
            <a href="#">User Management ▾</a>
            <ul>
                <li><a href="add_user.php">Add User</a></li>
                <li><a href="view_users.php">View Users</a></li>
            </ul>
        </li>
        <li>
            <a href="#">Agencies ▾</a>
            <ul>
                <li><a href="add_agency.php">Add Agency</a></li>
                <li><a href="view_agencies.php">View Agencies</a></li>
            </ul>
        </li>
        <?php endif; ?>
    </ul>

    <div class="user-info">
        <button class="user-info-btn"><?= htmlspecialchars($username) ?> ▾</button>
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

<div class="container form-container">
    <h2>Edit Task Letter #<?= $task_id ?></h2>

    <?php if($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div>
            <label>Letter Reference</label>
            <input type="text" name="letter_ref" required placeholder="e.g. LTR-2023-001"
                   value="<?= htmlspecialchars($task_data['letter_ref']) ?>">
        </div>

        <div>
            <label>Letter Date</label>
            <input type="date" name="letter_date" required
                   value="<?= htmlspecialchars($task_data['letter_date']) ?>">
        </div>

        <div>
            <label>Title</label>
            <input type="text" name="Title" required placeholder="Subject of the letter"
                   value="<?= htmlspecialchars($task_data['Title']) ?>">
        </div>

        <div>
            <label>Request Date</label>
            <input type="date" name="request_date"
                   value="<?= htmlspecialchars($task_data['request_date']) ?>">
        </div>

        <div style="grid-column: span 2">
            <label>Description</label>
            <textarea name="description" placeholder="Enter details regarding the task..."><?= htmlspecialchars($task_data['description']) ?></textarea>
        </div>

        <div>
            <label>Assign Agencies (Hold Ctrl to select multiple)</label>
            <select name="assigned_agencies[]" multiple required style="height: 120px;">
                <?php foreach ($agencies_all as $id => $name): ?>
                    <option value="<?= $id ?>"
                        <?= in_array($id, $current_ag_ids) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Status</label>
            <select name="status">
                <option value="Pending" <?= $task_data['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Completed" <?= $task_data['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </div>

        <div style="grid-column: span 2">
            <label>Attach New File (PDF, DOC, Image only)</label>
            <input type="file" name="letter_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
            <?php if ($task_data['file_path']): ?>
                <div class="file-info">
                    Existing File: <a href="<?= htmlspecialchars($task_data['file_path']) ?>" target="_blank">View Current File</a>
                    (Uploading a new file will replace the existing one.)
                </div>
            <?php else: ?>
                 <div class="file-info">No file currently attached.</div>
            <?php endif; ?>
        </div>

        <button type="submit" name="submit">Update Task Letter</button>
    </form>
</div>

<footer style="background:#004d99;color:white;text-align:center;padding:15px;margin-top:30px;">
    © <?= date("Y") ?> Letter Dispatching System
</footer>

</body>
</html>