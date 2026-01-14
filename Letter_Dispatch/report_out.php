<?php
require "config.php";
checkLogin();

/* ---------------- SESSION DATA ---------------- */
$username = $_SESSION['username'] ?? 'User';
$user_id  = $_SESSION['user_id'] ?? 0;
$role     = $_SESSION['role'] ?? 'user';

/* ---------------- FLASH MESSAGE ---------------- */
$message = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

/* ---------------- FETCH USER DESK ---------------- */
$desk = '';
$u = $conn->prepare("SELECT desk FROM users WHERE id=?");
$u->bind_param("i", $user_id);
$u->execute();
$u->bind_result($desk);
$u->fetch();
$u->close();

/* ---------------- FORM SUBMIT ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $letter_ref  = str_replace(' ', '', $_POST['letter_ref'] ?? '');
    $letter_date = $_POST['letter_date'] ?? '';
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $receiver    = trim($_POST['receiver'] ?? '');
    $comment     = trim($_POST['comment'] ?? '');

    /* ---------- DATE VALIDATION (Server-side) ---------- */
    $today = date('Y-m-d');
    if ($letter_date > $today) {
        $_SESSION['flash_msg'] = "❌ ERROR: Letter date cannot be in the future!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    /* ---------- DUPLICATE CHECK ---------- */
    $check_stmt = $conn->prepare("SELECT id FROM sent_letters WHERE letter_ref = ?");
    $check_stmt->bind_param("s", $letter_ref);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $_SESSION['flash_msg'] = "❌ ERROR: Reference <b>$letter_ref</b> already exists!";
        $check_stmt->close();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
    $check_stmt->close();

    /* ---------- FILE UPLOAD ---------- */
    $file_path = '';
    if (!empty($_FILES['upload_file']['name'])) {
        $dir = "uploads/sent_letters/";
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $safe_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", $_FILES['upload_file']['name']);
        $target    = $dir . time() . "_" . $safe_name;
        $ext       = strtolower(pathinfo($target, PATHINFO_EXTENSION));

        if (in_array($ext, ['pdf','docx','jpg','jpeg','png'])) {
            move_uploaded_file($_FILES['upload_file']['tmp_name'], $target);
            $file_path = $target;
        }
    }

    /* ---------- INSERT MAIN SENT LETTER ---------- */
    if ($letter_ref && $letter_date && $title && $receiver && $desk) {
        $stmt = $conn->prepare("INSERT INTO sent_letters 
            (letter_ref, letter_date, title, description, receiver, comment, created_by, desk, file_path) 
            VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssiss", $letter_ref, $letter_date, $title, $description, $receiver, $comment, $user_id, $desk, $file_path);

        if($stmt->execute()){
            $sent_letter_id = $stmt->insert_id;

            // ---------- INSERT MULTIPLE DISPATCH LINKS ----------
            if (!empty($_POST['dispatch_id'])) {
                $linkDispatch = $conn->prepare("INSERT IGNORE INTO sent_letter_dispatches (sent_letter_id, dispatch_id) VALUES (?, ?)");
                foreach ($_POST['dispatch_id'] as $did) {
                    $did = (int)$did;
                    $linkDispatch->bind_param("ii", $sent_letter_id, $did);
                    $linkDispatch->execute();
                }
                $linkDispatch->close();
            }

            // ---------- INSERT MULTIPLE TASK LETTER LINKS ----------
            if (!empty($_POST['task_letter_id'])) {
                $linkTask = $conn->prepare("INSERT IGNORE INTO sent_letter_task_letters (sent_letter_id, task_letter_id) VALUES (?, ?)");
                foreach ($_POST['task_letter_id'] as $tid) {
                    $tid = (int)$tid;
                    $linkTask->bind_param("ii", $sent_letter_id, $tid);
                    $linkTask->execute();
                }
                $linkTask->close();
            }

            $_SESSION['flash_msg'] = "✅ Sent Letter Saved Successfully (Ref: $letter_ref)";
        }
        $stmt->close();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

/* ---------------- DATA FETCHING FOR FILTERS ---------------- */
// Fetch all desks for filter
$desks = [];
$deskQuery = $conn->query("SELECT DISTINCT desk FROM sent_letters WHERE desk IS NOT NULL AND desk != '' ORDER BY desk ASC");
if ($deskQuery) {
    while ($d = $deskQuery->fetch_assoc()) {
        $desks[] = $d['desk'];
    }
}

// Fetch all receivers for filter
$receivers = $conn->query("SELECT DISTINCT receiver FROM sent_letters WHERE receiver IS NOT NULL AND receiver != '' ORDER BY receiver ASC");
$receiver_list = [];
if ($receivers) {
    while ($r = $receivers->fetch_assoc()) {
        $receiver_list[] = $r['receiver'];
    }
}

/* ---------------- APPLY FILTERS ---------------- */
$where = [];
$filter_params = [];
$filter_types = "";

// Date filter
if (!empty($_GET['from_date']) && !empty($_GET['to_date'])) {
    $where[] = "letter_date BETWEEN ? AND ?";
    $filter_params[] = $_GET['from_date'];
    $filter_params[] = $_GET['to_date'];
    $filter_types .= "ss";
} elseif (!empty($_GET['from_date'])) {
    $where[] = "letter_date >= ?";
    $filter_params[] = $_GET['from_date'];
    $filter_types .= "s";
} elseif (!empty($_GET['to_date'])) {
    $where[] = "letter_date <= ?";
    $filter_params[] = $_GET['to_date'];
    $filter_types .= "s";
}

// Desk filter
if (!empty($_GET['desk_filter'])) {
    $where[] = "desk = ?";
    $filter_params[] = $_GET['desk_filter'];
    $filter_types .= "s";
}

// Receiver filter
if (!empty($_GET['receiver_filter'])) {
    $where[] = "receiver = ?";
    $filter_params[] = $_GET['receiver_filter'];
    $filter_types .= "s";
}

// Build WHERE clause
$whereSQL = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

/* ---------------- FETCH FILTERED DATA ---------------- */
$sent_list_sql = "SELECT * FROM sent_letters $whereSQL ORDER BY id DESC LIMIT 100";
$sent_list = false;

if (count($filter_params) > 0) {
    $stmt = $conn->prepare($sent_list_sql);
    if ($stmt) {
        $stmt->bind_param($filter_types, ...$filter_params);
        $stmt->execute();
        $sent_list = $stmt->get_result();
    }
} else {
    $sent_list = $conn->query($sent_list_sql);
}

/* ---------------- DATA FOR FORM DROPDOWNS ---------------- */
$receivers_for_form = $conn->query("SELECT agency_name FROM agency ORDER BY agency_name");
$dispatches = $conn->query("SELECT id, letter_ref FROM dispatches ORDER BY id");
$task_letters = $conn->query("SELECT id, letter_ref FROM task_letters ORDER BY id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Sent Letters - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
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

/* Main Container */
.container {
  background: #fff;
  border-radius: 15px;
  box-shadow: 0 10px 25px rgba(0,0,0,0.2);
  width: 95%;
  max-width: 1600px;
  padding: 30px;
  margin: 30px auto;
}
.container h2 { 
  color: #007BFF; 
  margin-bottom: 20px; 
  text-align: center;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}

/* Messages */
.message { 
  text-align: center; 
  font-weight: 600; 
  margin-bottom: 15px; 
  padding: 12px 20px;
  border-radius: 8px;
  font-size: 14px;
}
.message.success { 
  color: #155724; 
  background-color: #d4edda;
  border: 1px solid #c3e6cb;
}
.message.error { 
  color: #721c24; 
  background-color: #f8d7da;
  border: 1px solid #f5c6cb;
}

/* Filter Bar */
.filter-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: flex-end;
  gap: 12px;
  margin-bottom: 20px;
  padding: 15px;
  background: #f8f9fa;
  border-radius: 8px;
  border-left: 4px solid #007BFF;
}
.filter-bar label {
  font-size: 13px;
  font-weight: 500;
  margin-bottom: 5px;
  color: #333;
}
.filter-bar select, .filter-bar input {
  padding: 8px 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 13px;
  min-width: 150px;
}
.filter-bar button {
  padding: 8px 16px;
  background: #007BFF;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 5px;
}
.filter-bar button:hover {
  background: #0056b3;
}
.filter-bar a {
  padding: 8px 16px;
  background: #6c757d;
  color: white;
  text-decoration: none;
  border-radius: 6px;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 5px;
}
.filter-bar a:hover {
  background: #5a6268;
}

/* Form */
form { 
  display: grid; 
  grid-template-columns: 1fr 1fr; 
  gap: 15px;
  margin-bottom: 30px;
}
label { 
  font-weight: 500; 
  margin-bottom: 5px; 
  display: block; 
  color: #333; 
  font-size: 14px; 
}
input, select, textarea {
  width: 100%;
  padding: 10px;
  border: 1px solid #ccc;
  border-radius: 8px;
  font-size: 14px;
  transition: 0.3s;
}
input:focus, select:focus, textarea:focus { 
  border-color: #007BFF; 
  outline: none;
  box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
}
textarea { 
  resize: vertical; 
  height: 80px; 
  grid-column: span 2; 
}

/* Required field indicator */
.required::after {
  content: " *";
  color: #dc3545;
}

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

button {
  grid-column: span 2;
  padding: 12px;
  background: #007BFF;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: 0.3s;
  font-size: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}
button:hover { 
  background: #0056b3; 
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,123,255,0.3);
}

/* Search Bar */
.search-bar { 
  margin: 20px 0; 
  padding: 12px; 
  border: 2px solid #007BFF; 
  width: 100%; 
  border-radius: 8px; 
  font-size: 1rem; 
}

/* Table */
table { 
  width: 100%; 
  border-collapse: collapse; 
  margin-top: 10px; 
  min-width: 800px;
}
th, td { 
  padding: 12px; 
  text-align: left; 
  border-bottom: 1px solid #eee; 
  font-size: 13px; 
}
th { 
  background: #007BFF; 
  color: white; 
  font-weight: 500; 
}
tr:hover { 
  background: #f9f9f9; 
}
tr:nth-child(even) { 
  background: #f5f5f5; 
}

/* Action Buttons */
.action-btns { 
  display: flex; 
  gap: 5px; 
  flex-wrap: wrap; 
}
.action-btns a { 
  padding: 6px 10px; 
  border-radius: 5px; 
  color: #fff; 
  text-decoration: none; 
  font-size: 11px; 
  font-weight: bold; 
  display: inline-block; 
  text-align: center; 
  transition: 0.2s; 
}
.edit-btn { background: #17a2b8; }
.delete-btn { background: #dc3545; }
.view-btn { background: #6c757d; }
.view-Links-btn { background: #28a745; }
.edit-btn:hover { background: #138496; }
.delete-btn:hover { background: #b02a37; }
.view-btn:hover { background: #5a6268; }
.view-Links-btn:hover { background: #218838; }

/* Footer */
footer {
  text-align: center;
  padding: 12px;
  background: #004d99;
  color: #fff;
  margin-top: auto;
  width: 100%;
  font-size:12px;
}
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
  <div class="logo">Letter Dispatching System</div>
  <ul>
    <li><a href="home.php">Home</a></li>
    <li><a href="dispatch.php">Add Dispatch</a></li>
    <li><a href="view_dispatch.php">View Dispatch</a></li>
    <li><a href="task_letters.php">Add Task Assignments</a></li>
  </ul>
</div>

<!-- Main container for Add Sent Letter Form -->
<div class="container">
  <h2> Add Sent Letter</h2>
  
  <?php if ($message): ?>
    <div class="message <?= strpos($message, '❌') !== false ? 'error' : 'success' ?>">
      <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" id="sentLetterForm" onsubmit="return validateForm()">
    <div>
      <label class="required">Letter Reference</label>
      <input type="text" name="letter_ref" id="letter_ref" required 
             oninput="removeSpaces(this)"
             placeholder="Enter without spaces">
      <span class="help-text">No spaces allowed. Will be auto-removed. Must be unique.</span>
    </div>
    
    <div>
      <label class="required">Letter Date</label>
      <input type="date" name="letter_date" id="letter_date" required 
             value="<?= date('Y-m-d') ?>"
             max="<?= date('Y-m-d') ?>">
    </div>
    
    <div style="grid-column: span 2;">
      <label class="required">Title</label>
      <input type="text" name="title" required 
             placeholder="Enter letter title">
    </div>
    
    <textarea name="description" placeholder="Description (optional)..."></textarea>
    
    <div>
      <label class="required">Receiver</label>
      <select name="receiver" required>
        <option value="">-- Select Receiver --</option>
        <?php while($r = $receivers_for_form->fetch_assoc()): ?>
          <option value="<?= htmlspecialchars($r['agency_name']) ?>">
            <?= htmlspecialchars($r['agency_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    
    <div>
      <label>Comment</label>
      <textarea name="comment" placeholder="Comment (optional)..."></textarea>
    </div>
    
    <div>
      <label>Link to Dispatches (Optional)</label>
      <select name="dispatch_id[]" multiple style="height: 100px;">
        <option disabled>-- Hold Ctrl to select multiple --</option>
        <?php while($d = $dispatches->fetch_assoc()): ?>
          <option value="<?= $d['id'] ?>"><?= $d['id'] ?> | <?= htmlspecialchars($d['letter_ref']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    
    <div>
      <label>Link to Task Letters (Optional)</label>
      <select name="task_letter_id[]" multiple style="height: 100px;">
        <option disabled>-- Hold Ctrl to select multiple --</option>
        <?php while($t = $task_letters->fetch_assoc()): ?>
          <option value="<?= $t['id'] ?>"><?= $t['id'] ?> | <?= htmlspecialchars($t['letter_ref']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    
    <div>
      <label>Upload File (PDF/DOCX/Images)</label>
      <input type="file" name="upload_file" accept=".pdf,.docx,.jpg,.jpeg,.png">
      <span class="help-text">Max 10MB. PDF, DOCX, JPG, PNG only.</span>
    </div>
    
    <div>
      <label>Entered By</label>
      <input type="text" value="<?= htmlspecialchars($username); ?>" readonly 
             style="background:#f8f9fa; cursor:not-allowed;">
    </div>
    
    <button type="submit" name="submit">
      <i class="fas fa-save"></i> Save Sent Letter
    </button>
  </form>
</div>

<!-- Recent Sent Letters Section -->
<div class="container">
  <h2>Sent Letters List</h2>
  
  <!-- Filter Bar -->
  <div class="filter-bar">
    <form method="GET" action="report_out.php" style="display: contents;">
      <div>
        <label for="from_date">From Date</label>
        <input type="date" name="from_date" id="from_date" 
               value="<?= htmlspecialchars($_GET['from_date'] ?? '') ?>"
               max="<?= date('Y-m-d') ?>">
      </div>
      
      <div>
        <label for="to_date">To Date</label>
        <input type="date" name="to_date" id="to_date" 
               value="<?= htmlspecialchars($_GET['to_date'] ?? '') ?>"
               max="<?= date('Y-m-d') ?>">
      </div>
      
      <div>
        <label for="desk_filter">Desk</label>
        <select name="desk_filter" id="desk_filter">
          <option value="">All Desks</option>
          <?php foreach($desks as $desk_name): ?>
            <option value="<?= htmlspecialchars($desk_name) ?>" 
                    <?= (isset($_GET['desk_filter']) && $_GET['desk_filter'] == $desk_name) ? 'selected' : '' ?>>
              <?= htmlspecialchars($desk_name) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      
      <div>
        <label for="receiver_filter">Receiver</label>
        <select name="receiver_filter" id="receiver_filter">
          <option value="">All Receivers</option>
          <?php foreach($receiver_list as $receiver_name): ?>
            <option value="<?= htmlspecialchars($receiver_name) ?>" 
                    <?= (isset($_GET['receiver_filter']) && $_GET['receiver_filter'] == $receiver_name) ? 'selected' : '' ?>>
              <?= htmlspecialchars($receiver_name) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      
      <div>
        <button type="submit">
          <i class="fas fa-filter"></i> Apply Filters
        </button>
      </div>
      
      <?php if (!empty($_GET['from_date']) || !empty($_GET['to_date']) || !empty($_GET['desk_filter']) || !empty($_GET['receiver_filter'])): ?>
      <div>
        <a href="report_out.php">
          <i class="fas fa-times"></i> Clear Filters
        </a>
      </div>
      <?php endif; ?>
    </form>
  </div>
  
  <input type="text" id="searchBar" class="search-bar" 
         placeholder="🔍 Search by Reference, Title, or Receiver..." 
         onkeyup="filterTable()">

  <div style="overflow-x: auto;">
    <table id="lettersTable">
      <thead>
        <tr>
          <th>Ref No</th>
          <th>Date</th>
          <th>Title</th>
          <th>Receiver</th>
          <th>Desk</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if($sent_list && $sent_list->num_rows > 0): ?>
          <?php while($row = $sent_list->fetch_assoc()): ?>
          <tr>
            <td><b><?= htmlspecialchars($row['letter_ref']) ?></b></td>
            <td><?= htmlspecialchars($row['letter_date']) ?></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['receiver']) ?></td>
            <td><?= htmlspecialchars($row['desk']) ?></td>
            <td>
              <div class="action-btns">
                <?php if (!empty($row['file_path'])): ?>
                  <a href="<?= htmlspecialchars($row['file_path']) ?>" target="_blank" class="view-btn">
                    <i class="fas fa-eye"></i> View File
                  </a>
                <?php endif; ?>
                <a href="edit_sent_letter.php?id=<?= $row['id'] ?>" class="edit-btn">
                  <i class="fas fa-edit"></i> Edit
                </a>
                <a href="delete_sent_letter.php?id=<?= $row['id'] ?>" class="delete-btn" 
                   onclick="return confirm('Are you sure you want to delete this letter?')">
                  <i class="fas fa-trash"></i> Delete
                </a>
                <a href="view_links.php?id=<?= $row['id'] ?>" class="view-Links-btn">
                  <i class="fas fa-link"></i> View Links
                </a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" style="text-align: center; padding: 20px; color: #666;">
              <?php 
              if (isset($_GET['from_date']) || isset($_GET['to_date']) || isset($_GET['desk_filter']) || isset($_GET['receiver_filter'])) {
                echo "No sent letters found for the selected filters.";
              } else {
                echo "No sent letters found.";
              }
              ?>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<footer>
  © <?= date("Y"); ?> Letter Dispatching System. All Rights Reserved.
</footer>

<script>
// Function to remove spaces from letter reference
function removeSpaces(input) {
    input.value = input.value.replace(/\s+/g, '');
}

// Helper functions for error handling
function showError(inputElement, message) {
    inputElement.classList.add('error-border');
    inputElement.focus();
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'help-text form-error';
    errorDiv.style.color = '#dc3545';
    errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    
    // Insert error message after the input element
    inputElement.parentNode.appendChild(errorDiv);
}

function removeError(inputElement) {
    inputElement.classList.remove('error-border');
    const errorDiv = inputElement.parentNode.querySelector('.form-error');
    if (errorDiv) {
        errorDiv.remove();
    }
}

// Form validation before submit
function validateForm() {
    const letterRef = document.getElementById('letter_ref');
    const letterDate = document.getElementById('letter_date');
    const today = new Date().toISOString().split('T')[0]; // Get today's date in YYYY-MM-DD format
    
    let isValid = true;
    
    // Remove any existing error messages
    document.querySelectorAll('.form-error').forEach(el => el.remove());
    
    // 1. Check letter reference for spaces
    if (letterRef.value.includes(' ')) {
        showError(letterRef, 'Letter Reference cannot contain spaces');
        isValid = false;
    } else {
        removeError(letterRef);
    }
    
    // 2. Check if letter reference is empty
    if (!letterRef.value.trim()) {
        showError(letterRef, 'Letter Reference is required');
        isValid = false;
    }
    
    // 3. Date validation - Compare date strings (YYYY-MM-DD format)
    if (letterDate.value) {
        if (letterDate.value > today) {
            showError(letterDate, 'Letter date cannot be in the future');
            isValid = false;
        } else {
            removeError(letterDate);
        }
    }
    
    return isValid;
}

// Initialize date field with today's date if empty
document.addEventListener('DOMContentLoaded', function() {
    const letterDate = document.getElementById('letter_date');
    const today = new Date().toISOString().split('T')[0];
    
    if (!letterDate.value) {
        letterDate.value = today;
    }
    
    // Set max attribute to today
    letterDate.max = today;
    
    // Auto-format letter reference to remove spaces on page load
    const letterRef = document.getElementById('letter_ref');
    if (letterRef.value) {
        letterRef.value = letterRef.value.replace(/\s+/g, '');
    }
    
    // Initialize filter dates
    const fromDate = document.getElementById('from_date');
    const toDate = document.getElementById('to_date');
    
    // Set toDate to today if not set
    if (toDate && !toDate.value) {
        toDate.value = today;
    }
    
    // Set fromDate to 30 days ago if not set
    if (fromDate && !fromDate.value) {
        const date = new Date();
        date.setDate(date.getDate() - 30);
        const thirtyDaysAgo = date.toISOString().split('T')[0];
        fromDate.value = thirtyDaysAgo;
    }
});

// Table search filter
function filterTable() {
    let filter = document.getElementById("searchBar").value.toLowerCase();
    let rows = document.getElementById("lettersTable").getElementsByTagName("tr");
    
    // Start from index 1 to skip the header row
    for (let i = 1; i < rows.length; i++) {
        let rowText = rows[i].innerText.toLowerCase();
        rows[i].style.display = rowText.includes(filter) ? "" : "none";
    }
}

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>
</body>
</html>