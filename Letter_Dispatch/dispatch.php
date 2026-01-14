<?php
require "config.php";
checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';
$message = "";
$message_type = ""; // success or error

// Fetch agencies for dropdown
$agencies = [];
$result = $conn->query("SELECT id, agency_name FROM agency ORDER BY agency_name ASC");
while ($row = $result->fetch_assoc()) {
    $agencies[] = $row;
}

// Fetch previous CDR numbers for preview and validation
$previous_cdr_numbers = [];
$cdr_result = $conn->query("SELECT DISTINCT cdr_no FROM dispatches WHERE cdr_no IS NOT NULL AND cdr_no != '' ORDER BY entered_date DESC LIMIT 10");
while ($row = $cdr_result->fetch_assoc()) {
    $previous_cdr_numbers[] = $row['cdr_no'];
}

// Check for duplicate letter reference
function isDuplicateLetterRef($letter_ref, $conn) {
    $stmt = $conn->prepare("SELECT id FROM dispatches WHERE letter_ref = ?");
    $stmt->bind_param("s", $letter_ref);
    $stmt->execute();
    $stmt->store_result();
    $count = $stmt->num_rows;
    $stmt->close();
    return $count > 0;
}

// Check for duplicate CDR number
function isDuplicateCDR($cdr_no, $conn) {
    if (empty($cdr_no)) return false;
    
    $stmt = $conn->prepare("SELECT id FROM dispatches WHERE cdr_no = ?");
    $stmt->bind_param("s", $cdr_no);
    $stmt->execute();
    $stmt->store_result();
    $count = $stmt->num_rows;
    $stmt->close();
    return $count > 0;
}

// Handle form submission
if (isset($_POST['submit'])) {
    $letter_ref = trim($_POST['letter_ref']);
    $letter_date = trim($_POST['letter_date']);
    $dispatch_date = trim($_POST['dispatch_date']);
    $cdr_no = trim($_POST['cdr_no']);
    $letter_title = trim($_POST['letter_title']);
    $letter_category = trim($_POST['letter_category']);
    $from_agency = trim($_POST['from_agency']);
    $description = trim($_POST['description']);
    $entered_by = $_SESSION['username'];
    $entered_date = date('Y-m-d H:i:s');
    $file_path = "";

    // Remove spaces from letter reference
    $letter_ref = str_replace(' ', '', $letter_ref);
    
    // Validate letter reference (no spaces)
    if (strpos($letter_ref, ' ') !== false) {
        $message = "❌ Letter Reference cannot contain spaces.";
        $message_type = "error";
    }
    // Check for duplicate letter reference
    elseif (isDuplicateLetterRef($letter_ref, $conn)) {
        $message = "❌ Letter Reference '{$letter_ref}' already exists. Please use a unique reference.";
        $message_type = "error";
    }
    // Check for duplicate CDR number
    elseif (!empty($cdr_no) && isDuplicateCDR($cdr_no, $conn)) {
        $message = "❌ CDR Number '{$cdr_no}' already exists. Please use a unique CDR number.";
        $message_type = "error";
    }
    else {
        // File upload
        if (isset($_FILES['upload_file']) && $_FILES['upload_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = "uploads/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $file_name = basename($_FILES['upload_file']['name']);
            $target_file = $upload_dir . time() . "_" . preg_replace("/[^a-zA-Z0-9\._-]/", "_", $file_name);
            $file_ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            if (in_array($file_ext, ["pdf", "docx"])) {
                if (move_uploaded_file($_FILES['upload_file']['tmp_name'], $target_file)) {
                    $file_path = $target_file;
                } else {
                    $message = "❌ File upload failed.";
                    $message_type = "error";
                }
            } else {
                $message = "❌ Only PDF or DOCX files allowed.";
                $message_type = "error";
            }
        }

        if (!$message) {
            if ($letter_ref === "" || $letter_date === "" || $dispatch_date === "" || $letter_title === "" || $letter_category === "" || $from_agency === "") {
                $message = "❌ Please fill all required fields.";
                $message_type = "error";
            } else {
                $stmt = $conn->prepare("INSERT INTO dispatches 
                    (letter_ref, letter_date, dispatch_date, cdr_no, letter_title, letter_category, from_agency, description, entered_by, entered_date, file_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssssssss", $letter_ref, $letter_date, $dispatch_date, $cdr_no, $letter_title, $letter_category, $from_agency, $description, $entered_by, $entered_date, $file_path);

                if ($stmt->execute()) {
                    $message = "✅ Dispatch record added successfully!";
                    $message_type = "success";
                    
                    // Clear form by redirecting to avoid resubmission
                    header("Location: dispatch.php?success=1");
                    exit();
                } else {
                    $message = "❌ Error: " . $conn->error;
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    }
}

// Show success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $message = "✅ Dispatch record added successfully!";
    $message_type = "success";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Dispatch - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Roboto',sans-serif; }
body {
  background: linear-gradient(135deg, #6dd5ed, #2193b0);
  min-height:100vh;
  display:flex;
  flex-direction:column;
  color:#333;
}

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

/* Dropdown */
.navbar li { position:relative; }
.navbar li ul {
  display:none;
  position:absolute;
  top:25px;
  left:0;
  background:#007BFF;
  padding:8px 0;
  border-radius:6px;
  min-width:150px;
  box-shadow:0 4px 10px rgba(0,0,0,0.2);
}
.navbar li:hover ul { display:block; }
.navbar li ul li a { display:block; padding:8px 15px; }
.navbar li ul li a:hover { background:#0056b3; }

/* Main Container */
.container {
  background:#fff;
  border-radius:15px;
  box-shadow:0 10px 25px rgba(0,0,0,0.2);
  width:90%;
  max-width:900px;
  padding:30px;
  margin:40px auto;
}
.container h2 { color: #007BFF; margin-bottom:20px; text-align:center; }

/* Messages */
.message { 
  text-align:center; 
  font-weight:600; 
  margin-bottom:15px; 
  padding:12px 20px;
  border-radius:8px;
  font-size:14px;
}
.message.success { 
  color:#155724; 
  background-color:#d4edda;
  border:1px solid #c3e6cb;
}
.message.error { 
  color:#721c24; 
  background-color:#f8d7da;
  border:1px solid #f5c6cb;
}

/* CDR Preview Section */
.cdr-preview-section {
  background:#e9ecef;
  padding:15px;
  border-radius:8px;
  margin-bottom:20px;
  border-left:4px solid #007BFF;
}
.cdr-preview-section h4 {
  color:#004d99;
  margin-bottom:10px;
  font-size:14px;
  display:flex;
  align-items:center;
  gap:8px;
}
.cdr-tags {
  display:flex;
  flex-wrap:wrap;
  gap:8px;
}
.cdr-tag {
  background:#fff;
  padding:6px 12px;
  border-radius:20px;
  font-size:12px;
  color:#555;
  border:1px solid #ddd;
  cursor:pointer;
  transition:all 0.3s;
}
.cdr-tag:hover {
  background:#007BFF;
  color:white;
  border-color:#007BFF;
  transform:translateY(-2px);
}

/* Form */
form { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
label { font-weight:500; margin-bottom:5px; display:block; color:#333; font-size:14px; }
input, select, textarea {
  width:100%;
  padding:10px;
  border:1px solid #ccc;
  border-radius:8px;
  font-size:14px;
  transition:0.3s;
}
input:focus, select:focus, textarea:focus { 
  border-color:#007BFF; 
  outline:none;
  box-shadow:0 0 0 2px rgba(0,123,255,0.25);
}
textarea { resize:vertical; height:80px; grid-column:span 2; }

/* Required field indicator */
.required::after {
  content:" *";
  color:#dc3545;
}

button {
  grid-column:span 2;
  padding:12px;
  background:#007BFF;
  color:#fff;
  border:none;
  border-radius:8px;
  font-weight:600;
  cursor:pointer;
  transition:0.3s;
  font-size:16px;
  display:flex;
  align-items:center;
  justify-content:center;
  gap:10px;
}
button:hover { 
  background:#0056b3; 
  transform:translateY(-2px);
  box-shadow:0 4px 12px rgba(0,123,255,0.3);
}

/* Form validation styles */
input.error-border, select.error-border {
  border-color:#dc3545;
  box-shadow:0 0 0 2px rgba(220,53,69,0.25);
}

.help-text {
  font-size:12px;
  color:#666;
  margin-top:4px;
  display:block;
}

footer {
  text-align:center;
  padding:12px;
  background: #004d99;
  color:#fff;
  margin-top:auto;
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
    <a href="view_dispatch.php">View Dispatch</a>  
    <a href="task_letters.php">Add Task Assignments</a>
    <a href="report_out.php">Add Sent Letters</a>
  </ul>
</div>

<!-- Dispatch Form -->
<div class="container">
  <h2>Add New Dispatch</h2>
  
  <?php if ($message): ?>
    <div class="message <?= $message_type ?>">
      <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>
  
  <!-- CDR Number Preview Section -->
  <?php if (!empty($previous_cdr_numbers)): ?>
  <div class="cdr-preview-section">
    <h4><i class="fas fa-history"></i> Recent CDR Numbers (Click to use)</h4>
    <div class="cdr-tags" id="cdrTags">
      <?php foreach($previous_cdr_numbers as $cdr): ?>
        <?php if (!empty($cdr)): ?>
          <span class="cdr-tag" onclick="setCDRNumber('<?= htmlspecialchars($cdr, ENT_QUOTES) ?>')">
            <?= htmlspecialchars($cdr) ?>
          </span>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" id="dispatchForm" onsubmit="return validateForm()">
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
             value="<?= date('Y-m-d') ?>">
    </div>
    <div>
      <label class="required">Dispatch Date</label>
      <input type="date" name="dispatch_date" id="dispatch_date" required 
             value="<?= date('Y-m-d') ?>">
    </div>
    <div>
      <label>CDR Number</label>
      <input type="text" name="cdr_no" id="cdr_no" 
             placeholder="e.g., 2025/001"
             oninput="checkDuplicateCDR(this)">
      
    </div>
    <div style="grid-column:span 2;">
      <label class="required">Letter Title</label>
      <input type="text" name="letter_title" required 
             placeholder="Enter letter title">
    </div>
    <div>
      <label class="required">Letter Category</label>
      <select name="letter_category" required>
        <option value="">-- Select Category --</option>
        <option value="MISR">MISR</option>
        <option value="INFO">INFO</option>
        <option value="Police Report">Police Report</option>

      </select>
    </div>
    <div>
      <label class="required">From Agency</label>
      <select name="from_agency" required>
        <option value="">-- Select Agency --</option>
        <?php foreach($agencies as $a): ?>
          <option value="<?= htmlspecialchars($a['agency_name']); ?>">
            <?= htmlspecialchars($a['agency_name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Upload File (PDF/DOCX)</label>
      <input type="file" name="upload_file" accept=".pdf,.docx">
      <span class="help-text">Max 10MB. PDF or DOCX only.</span>
    </div>
    <div>
      <label>Entered By</label>
      <input type="text" value="<?= htmlspecialchars($username); ?>" readonly 
             style="background:#f8f9fa; cursor:not-allowed;">
    </div>
    <textarea name="description" placeholder="Description (optional)..."></textarea>
    <button type="submit" name="submit">
      <i class="fas fa-save"></i> Save Dispatch
    </button>
  </form>
</div>

<footer>
  © <?= date("Y"); ?> Letter Dispatching System. All Rights Reserved.
</footer>

<script>
// Function to remove spaces from letter reference
function removeSpaces(input) {
    input.value = input.value.replace(/\s+/g, '');
}

// Function to set CDR number from preview tags
function setCDRNumber(cdrNumber) {
    document.getElementById('cdr_no').value = cdrNumber;
    // Show confirmation message
    const messageDiv = document.createElement('div');
    messageDiv.className = 'message success';
    messageDiv.innerHTML = `CDR number "${cdrNumber}" selected. Click again to clear.`;
    messageDiv.style.marginTop = '10px';
    messageDiv.style.padding = '8px 15px';
    messageDiv.style.fontSize = '13px';
    
    const container = document.querySelector('.cdr-preview-section');
    container.appendChild(messageDiv);
    
    // Remove message after 3 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.remove();
        }
    }, 3000);
}

// Function to check for duplicate CDR in real-time
let cdrCheckTimeout;
function checkDuplicateCDR(input) {
    clearTimeout(cdrCheckTimeout);
    
    const cdrValue = input.value.trim();
    if (!cdrValue) return;
    
    cdrCheckTimeout = setTimeout(() => {
        // Remove any existing error message
        const existingError = input.parentNode.querySelector('.cdr-error');
        if (existingError) {
            existingError.remove();
        }
        
        // Check via AJAX if we want real-time validation
        // For now, just client-side formatting
        if (cdrValue.includes(' ')) {
            input.classList.add('error-border');
            const errorDiv = document.createElement('div');
            errorDiv.className = 'help-text';
            errorDiv.style.color = '#dc3545';
            errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> CDR number should not contain spaces';
            errorDiv.classList.add('cdr-error');
            input.parentNode.appendChild(errorDiv);
        } else {
            input.classList.remove('error-border');
        }
    }, 500);
}

// Form validation before submit
function validateForm() {
    const letterRef = document.getElementById('letter_ref');
    const cdrNo = document.getElementById('cdr_no');
    const letterDate = document.getElementById('letter_date');
    const dispatchDate = document.getElementById('dispatch_date');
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
    
    // Check CDR for spaces
    if (cdrNo.value.includes(' ')) {
        cdrNo.classList.add('error-border');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'help-text form-error';
        errorDiv.style.color = '#dc3545';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> CDR Number cannot contain spaces';
        cdrNo.parentNode.appendChild(errorDiv);
        isValid = false;
    } else {
        cdrNo.classList.remove('error-border');
    }
    
    // Date validation: Dispatch date should not be before letter date
    if (letterDate.value && dispatchDate.value) {
        const letterDateObj = new Date(letterDate.value);
        const dispatchDateObj = new Date(dispatchDate.value);
        
        if (dispatchDateObj < letterDateObj) {
            dispatchDate.classList.add('error-border');
            const errorDiv = document.createElement('div');
            errorDiv.className = 'help-text form-error';
            errorDiv.style.color = '#dc3545';
            errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Dispatch date cannot be before letter date';
            dispatchDate.parentNode.appendChild(errorDiv);
            isValid = false;
        } else {
            dispatchDate.classList.remove('error-border');
        }
    }
    
    return isValid;
}

// Initialize date fields with today's date if empty
document.addEventListener('DOMContentLoaded', function() {
    const letterDate = document.getElementById('letter_date');
    const dispatchDate = document.getElementById('dispatch_date');
    
    if (!letterDate.value) {
        letterDate.valueAsDate = new Date();
    }
    if (!dispatchDate.value) {
        dispatchDate.valueAsDate = new Date();
    }
    
    // Auto-format letter reference to remove spaces on page load
    const letterRef = document.getElementById('letter_ref');
    if (letterRef.value) {
        letterRef.value = letterRef.value.replace(/\s+/g, '');
    }
});

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>
</body>
</html>