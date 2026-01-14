<?php
require "config.php";

// Ensure session is started if not already in config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

checkLogin();

$username = $_SESSION['username'] ?? 'Users';
$role     = $_SESSION['role'] ?? 'user';
$rank     = $_SESSION['rank'] ?? '-';
$unit     = $_SESSION['unit'] ?? '-';

// Initialize message and error
$message = "";
$error   = "";

/* -------------------- CHECK FOR DUPLICATE LETTER REFERENCE -------------------- */
function isDuplicateLetterRef($letter_ref, $conn) {
    $stmt = $conn->prepare("SELECT id FROM task_letters WHERE letter_ref = ?");
    $stmt->bind_param("s", $letter_ref);
    $stmt->execute();
    $stmt->store_result();
    $count = $stmt->num_rows;
    $stmt->close();
    return $count > 0;
}

/* -------------------- FETCH AGENCIES (FOR ADD FORM) -------------------- */
$agencies_all = [];
$res = $conn->query("SELECT id, agency_name FROM agency ORDER BY agency_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $agencies_all[$row['id']] = $row['agency_name'];
    }
}

/* -------------------- FETCH UNIQUE DESK NAMES (FOR FILTER) -------------------- */
$desks_all = [];
// Get unique desk names from the user table
$res = $conn->query("SELECT DISTINCT desk FROM users WHERE desk IS NOT NULL AND desk != '' ORDER BY desk ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $desks_all[] = $row['desk'];
    }
}

/* -------------------- HANDLE FORM SUBMISSION (ADD) -------------------- */
if (isset($_POST['submit'])) {
    
    // START: Existing ADD logic
    $letter_ref     = trim($_POST['letter_ref']);
    $letter_date    = $_POST['letter_date'];
    $request_date   = !empty($_POST['request_date']) ? $_POST['request_date'] : date("Y-m-d");
    $title          = trim($_POST['Title']);
    $description    = trim($_POST['description']);
    $created_by     = $username;

    // Remove spaces from letter reference
    $letter_ref = str_replace(' ', '', $letter_ref);
    
    // Validate letter reference (no spaces)
    if (strpos($letter_ref, ' ') !== false) {
        $error = "❌ Letter Reference cannot contain spaces.";
    }
    // Check for duplicate letter reference
    elseif (isDuplicateLetterRef($letter_ref, $conn)) {
        $error = "❌ Letter Reference '{$letter_ref}' already exists. Please use a unique reference.";
    }

    $ag_ids = isset($_POST['assigned_agencies']) && is_array($_POST['assigned_agencies']) ? $_POST['assigned_agencies'] : [];
    $assigned_agencies = implode(",", $ag_ids);

    $file_path = NULL;
    $uploadOk = true;

    if (empty($error) && !empty($_FILES['letter_file']['name'])) {
        $upload_dir = "uploads/task_letters/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $file_name = basename($_FILES["letter_file"]["name"]);
        $target_file = $upload_dir . time() . "_" . preg_replace("/[^A-Za-z0-9_.]/", "", $file_name);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if ($_FILES["letter_file"]["size"] > 10000000) {
            $error = "Error: File is too large (Max 10MB).";
            $uploadOk = false;
        }

        $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        if (!in_array($imageFileType, $allowed_extensions)) {
            $error = "Error: Only PDF, DOC, DOCX, JPG & PNG files are allowed.";
            $uploadOk = false;
        }

        if ($uploadOk) {
            if (move_uploaded_file($_FILES["letter_file"]["tmp_name"], $target_file)) {
                $file_path = $target_file;
            } else {
                $error = "Error: Failed to upload file. Check directory permissions.";
            }
        }
    }

    if (empty($error)) {
        $stmt = $conn->prepare("
            INSERT INTO task_letters 
            (letter_ref, letter_date, request_date, Title, description, assigned_agencies, file_path, created_by, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
        ");

        $stmt->bind_param("ssssssss", $letter_ref, $letter_date, $request_date, $title, $description, $assigned_agencies, $file_path, $created_by);

        if ($stmt->execute()) {
            header("Location: task_letters.php?success=1");
            exit();
        } else {
            $error = "SQL Error: " . $stmt->error;
        }
        $stmt->close();
    }
    // END: Existing ADD logic
}

/* -------------------- HANDLE DELETE ACTION -------------------- */
if (isset($_GET['delete_id'])) {
    
    // START: Existing DELETE logic
    $delete_id = intval($_GET['delete_id']);

    $stmt_path = $conn->prepare("SELECT file_path FROM task_letters WHERE id = ?");
    $stmt_path->bind_param("i", $delete_id);
    $stmt_path->execute();
    $result_path = $stmt_path->get_result();
    $file_to_delete = $result_path->fetch_assoc()['file_path'] ?? null;
    $stmt_path->close();
    
    $stmt = $conn->prepare("DELETE FROM task_letters WHERE id = ?");
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        if ($file_to_delete && file_exists($file_to_delete)) {
            unlink($file_to_delete);
        }
        header("Location: task_letters.php?success_delete=1");
        exit();
    } else {
        $error = "SQL Error: Failed to delete Task Letter. " . $stmt->error;
    }
    $stmt->close();
    // END: Existing DELETE logic
}


/* -------------------- SUCCESS/ERROR MESSAGES -------------------- */
if (isset($_GET['success'])) {
    $message = "✅ Task Letter created successfully!";
}
if (isset($_GET['success_update'])) {
    $message = "✅ Task Letter updated successfully!";
}
if (isset($_GET['success_delete'])) {
    $message = "🗑️ Task Letter deleted successfully!";
}

/* -------------------- FETCH ALL TASK LETTERS (RESPONSE DESK FILTER) -------------------- */
$filter_desk_name = $_GET['desk_filter'] ?? '';
$where_clause = "";
$bind_types = "";
$bind_params = [];

if (!empty($filter_desk_name)) {
    // Filter by the creator's desk name (u.desk)
    $where_clause = " WHERE u.desk = ?";
    $bind_types = "s";
    $bind_params[] = $filter_desk_name;
}

// -------------------------------------------------------------------
// MODIFIED SQL QUERY: Joining with users table to get the Creator's Desk (u.desk)
// -------------------------------------------------------------------
$sql = "
    SELECT 
        t.*, 
        u.desk as creator_desk,  
        (SELECT COUNT(*) FROM task_replies r WHERE r.task_id = t.id) as reply_count
    FROM task_letters t
    LEFT JOIN users u ON t.created_by = u.username 
    " . $where_clause . "
    ORDER BY t.id DESC
";

$letters = false;
if (!empty($filter_desk_name)) {
    // Filtered query
    $stmt = $conn->prepare($sql);
    if (!$stmt) { die("SQL Prepare Error: " . $conn->error); }
    $stmt->bind_param($bind_types, ...$bind_params);
    $stmt->execute();
    $letters = $stmt->get_result();
    $stmt->close();
} else {
    // Unfiltered query
    $letters = $conn->query($sql);
}

if (!$letters) {
    die("SQL Error fetching task letters: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Task Letters - Letter Dispatch System</title>

<style>
/* -------------------- (Your Existing CSS Styles) -------------------- */
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Roboto', sans-serif; }
body {
  background: linear-gradient(135deg, #6dd5ed, #2193b0);
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  color: #333;
}

/* --- NAVBAR (Bright Blue Theme) --- */
.navbar {
    background-color: #007BFF;
    color: #fff;
    padding: 12px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    position: sticky;
    top: 0;
    z-index: 10;
}
.navbar .logo { font-size: 1.5rem; font-weight: bold; }
.navbar ul { list-style: none; display: flex; gap: 16px; align-items: center; font-size: 13px; }
.navbar a { color: #fff; text-decoration: none; font-weight: 500; padding: 10px 14px; border-radius: 6px; transition: 0.3s; }
.navbar a:hover { background: #0056b3; }

.navbar li { position: relative; }
.navbar li ul {
    display: none; 
    position: absolute; 
    top: 25px; 
    left: 0;
    background: #007BFF; 
    border-radius: 6px; 
    padding: 8px 0;
    min-width: 160px; 
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}
.navbar li:hover ul { display: block; }
.navbar li ul li a { padding: 8px 15px; display: block; font-size: 13px; }
.navbar li ul li a:hover { background: #0056b3; }

.user-info { position: relative; }
.user-info-btn { background: #007bff; border: none; padding: 8px 12px; color: white; border-radius: 6px; cursor: pointer; }
.user-info:hover .user-info-dropdown { display: block; }
.user-info-dropdown { display: none; position: absolute; right: 0; top: 40px; background: white; color: #333; padding: 12px; border-radius: 8px; min-width: 200px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); z-index: 101; }
.logout-btn { background: #e63946; padding: 8px 14px; border-radius: 6px; color: #fff; border: none; cursor: pointer; }

.container { width: 95%; max-width: 1600px; margin: 30px auto; }

/* --- NEW CSS FOR WIDER LIST CONTAINER --- */
.list-container-wide {
    width: 95%; /* Use 95% of viewport */
    max-width: 1600px; /* Increased maximum width */
    margin: 30px auto;
}
/* ------------------------------------------ */

.form-container { background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2); }
form { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
label { font-weight: 500; font-size: 14px; display: block; margin-bottom: 5px; }
input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; transition: 0.3s; }
input:focus, select:focus, textarea:focus { 
  border-color: #007BFF; 
  outline: none;
  box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
}
textarea { grid-column: span 2; height: 80px; resize: vertical; }
button[type=submit] { grid-column: span 2; background: #3498db; padding: 12px; border: none; color: white; border-radius: 8px; font-size: 16px; cursor: pointer; transition: 0.3s; }
button[type=submit]:hover { background: #2980b9; }

/* Form validation styles */
input.error-border, select.error-border {
  border-color: #dc3545;
  box-shadow: 0 0 0 2px rgba(220,53,69,0.25);
}

.help-text {
  font-size: 12px;
  color: #666;
  margin-top: 4px;
  display: block;
}

.table-container { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 1100px; } /* Increased min-width for new column */
th, td { padding: 12px; border: 1px solid #ddd; font-size: 14px; vertical-align: top; }
th { background: #3498db; color: white; text-align: left; }
tr:nth-child(even) { background: #f5f5f5; }
tr:hover { background-color: #c0c5e0ff; }

.button { background: #28a745; padding: 6px 12px; color: white; border-radius: 6px; text-decoration: none; font-size: 13px; }
.button:hover { background: #218838; }
.status-badge { padding: 5px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; }
.status-Pending { background: #f13413ff; color: #ffffffff; }
.status-Completed { background: #28a745; color: white; }

.alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; text-align: center; font-weight: bold; }
.alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

.agency-list { max-height: 100px; overflow-y: auto; display: block; font-size: 12px; color: #555; }

/* --- FOOTER --- */
footer {
  text-align: center;
  padding: 12px;
  background: #004d99;
  color: #fff;
  margin-top: auto;
  width: 100%;
  font-size:12px;
}

/* Required field indicator */
.required::after {
  content: " *";
  color: #dc3545;
}
</style>
</head>
<body>

<div class="navbar">
    <div class="logo">Letter Dispatching System</div>
    <ul>
        <li><a href="home.php">Home</a></li>
        <li><a href="dispatch.php">Add Dispatch</a></li>
        <li><a href="view_dispatch.php">View Dispatch</a></li>
        <li><a href="report_out.php">Add Sent Letters</a></li>
    </ul>
</div>

<div class="container form-container">
    <h2 style ="color: #007BFF;"> <center>Add New Task Letter</center></h2>

    <?php if($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="taskLetterForm" onsubmit="return validateForm()">
        <div>
            <label class="required">Letter Reference</label>
            <input type="text" name="letter_ref" id="letter_ref" required 
                   oninput="removeSpaces(this)"
                   placeholder="Enter without spaces"
                   value="<?= htmlspecialchars($_POST['letter_ref'] ?? '') ?>">
            <span class="help-text">No spaces allowed. Will be auto-removed. Must be unique.</span>
        </div>

        <div>
            <label class="required">Letter Date</label>
            <input type="date" name="letter_date" id="letter_date" required value="<?= htmlspecialchars($_POST['letter_date'] ?? date('Y-m-d')) ?>">
        </div>

        <div>
            <label>Title</label>
            <input type="text" name="Title" required placeholder="Subject of the letter" value="<?= htmlspecialchars($_POST['Title'] ?? '') ?>">
        </div>

        <div>
            <label>Request Date</label>
            <input type="date" name="request_date" value="<?= htmlspecialchars($_POST['request_date'] ?? date('Y-m-d')) ?>">
        </div>

        <div style="grid-column: span 2">
            <label>Description</label>
            <textarea name="description" placeholder="Enter details regarding the task..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <div>
            <label class="required">Assign Agencies (Hold Ctrl to select multiple)</label>
            <select name="assigned_agencies[]" multiple required style="height: 120px;">
                <?php foreach ($agencies_all as $id => $name): ?>
                    <option value="<?= $id ?>" 
                        <?php 
                        if (isset($_POST['assigned_agencies']) && is_array($_POST['assigned_agencies']) && in_array($id, $_POST['assigned_agencies'])) {
                            echo 'selected';
                        }
                        ?>>
                        <?= htmlspecialchars($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Attach File (PDF, DOC, Image only)</label>
            <input type="file" name="letter_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
        </div>

        <button type="submit" name="submit">Add Task Letter</button>
    </form>
</div>

<div class="list-container-wide table-container">
    
    <div style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px;">
        <h3 style="margin-top: 0; font-size: 1.1rem; color: #3498db;">Filter Task Letters by Response Desk</h3>
        <form method="GET" action="task_letters.php" style="display: flex; gap: 10px; align-items: flex-end;">
            <div style="flex-grow: 1;">
                <label for="desk_filter" style="font-size: 14px; font-weight: 500;">Select Desk</label>
                <select name="desk_filter" id="desk_filter" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
                    <option value="">-- Show All Desks --</option>
                    <?php foreach ($desks_all as $desk_name): ?>
                        <option value="<?= htmlspecialchars($desk_name) ?>"
                            <?= (!empty($filter_desk_name) && $filter_desk_name == $desk_name) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($desk_name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" style="background: #2ecc71; padding: 10px 15px; border: none; color: white; border-radius: 6px; cursor: pointer; height: 38px;">
                    Apply Filter
                </button>
            </div>
            <?php if (!empty($filter_desk_name)): ?>
            <div>
                <a href="task_letters.php" style="text-decoration: none; padding: 10px 15px; border-radius: 6px; background: #e74c3c; color: white; display: inline-block; height: 38px; line-height: 18px;">Clear Filter</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
    
    <h2>Task Letters List</h2>

    <table>
    <thead>
        <tr>
            <th width="5%">ID</th>
            <th width="20%">Letter Ref</th>
            <th width="10%">Dates</th>
            <th width="20%">Title</th>
            <th width="5%">Response Desk</th> 
            <th width="15%">Assigned Agencies</th>
            <th width="5%">Replies</th>
            <th width="5%">Status</th>
            <th width="5%">File</th>
            <th width="5%">Action</th>
        </tr>
    </thead>
    <tbody>
        <?php while($row = $letters->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['letter_ref']) ?></td>
            <td>
                <small><strong>Req:</strong> <?= $row['request_date'] ?></small><br>
                <small><strong>Let:</strong> <?= $row['letter_date'] ?></small>
            </td>
            <td><?= htmlspecialchars($row['Title']) ?></td>

            <td>
                <?= htmlspecialchars($row['creator_desk'] ?? 'N/A') ?>
            </td>

            <td>
                <div class="agency-list">
                <?php
                if (!empty($row['assigned_agencies'])) {
                    $assigned = explode(",", $row['assigned_agencies']);
                    $names = [];
                    foreach ($assigned as $aid) {
                        if (isset($agencies_all[$aid])) {
                            $names[] = $agencies_all[$aid];
                        }
                    }
                    echo $names ? htmlspecialchars(implode(", ", $names)) : "-";
                } else {
                    echo "-";
                }
                ?>
                </div>
            </td>

            <td style="text-align:center; font-weight:bold; color: #004d99;">
                <?= $row['reply_count'] ?>
            </td>

            <td>
                <span class="status-badge status-<?= $row['status'] ?>">
                    <?= htmlspecialchars($row['status']) ?>
                </span>
            </td>

            <td>
                <?php if ($row['file_path']): ?>
                    <a href="<?= htmlspecialchars($row['file_path']) ?>" target="_blank" style="text-decoration:none; color: #007bff;">
                        📄 View
                    </a>
                <?php else: ?>
                    <span style="color: #e60808ff;">No File</span>
                <?php endif; ?>
            </td>

            <td>
                <a class="button" href="reply_letters.php?task_id=<?= $row['id'] ?>" style="background: #007bff;margin-top:5px; display:block;">Reply</a>
                <a class="button" href="edit_task_letter.php?id=<?= $row['id'] ?>" style="background: #ffc107; margin-top:5px; display:block;">Edit</a>
                <a class="button"
                    href="task_letters.php?delete_id=<?= $row['id'] ?>"
                    onclick="return confirm('⚠️ WARNING: Are you sure you want to delete Task Letter ID <?= $row['id'] ?>? This will also delete any replies and is irreversible.');"
                    style="background: #dc3545; margin-top:5px; display:block;">
                    Delete
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
        <?php if($letters->num_rows == 0): ?>
            <tr><td colspan="10" style="text-align:center; padding: 20px;">No task letters found.</td></tr>
        <?php endif; ?>
    </tbody>
    </table>
</div>

<footer>
  © <?= date("Y"); ?> Letter Dispatching System. All Rights Reserved.
</footer>

<script>
// Function to remove spaces from letter reference
function removeSpaces(input) {
    input.value = input.value.replace(/\s+/g, '');
}

// Form validation before submit
function validateForm() {
    const letterRef = document.getElementById('letter_ref');
    let isValid = true;
    
    // Remove any existing error messages
    document.querySelectorAll('.form-error').forEach(el => el.remove());
    
    // Check letter reference for spaces
    if (letterRef.value.includes(' ')) {
        letterRef.classList.add('error-border');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'help-text form-error';
        errorDiv.style.color = '#dc3545';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Letter Reference cannot contain spaces';
        letterRef.parentNode.appendChild(errorDiv);
        isValid = false;
    } else {
        letterRef.classList.remove('error-border');
    }
    
    // Check if at least one agency is selected
    const agencySelect = document.querySelector('select[name="assigned_agencies[]"]');
    const selectedOptions = Array.from(agencySelect.selectedOptions);
    if (selectedOptions.length === 0) {
        agencySelect.classList.add('error-border');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'help-text form-error';
        errorDiv.style.color = '#dc3545';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Please select at least one agency';
        agencySelect.parentNode.appendChild(errorDiv);
        isValid = false;
    } else {
        agencySelect.classList.remove('error-border');
    }
    
    return isValid;
}

// Auto-format letter reference to remove spaces on page load
document.addEventListener('DOMContentLoaded', function() {
    const letterRef = document.getElementById('letter_ref');
    if (letterRef.value) {
        letterRef.value = letterRef.value.replace(/\s+/g, '');
    }
    
    // Initialize date field with today's date if empty
    const letterDate = document.getElementById('letter_date');
    if (!letterDate.value) {
        letterDate.valueAsDate = new Date();
    }
});

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>
</body>
</html>