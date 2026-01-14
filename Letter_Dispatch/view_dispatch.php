<?php
require "config.php";
checkLogin();

$role = $_SESSION['role'] ?? 'user';
$username = $_SESSION['username'] ?? 'User';

// --- Handle status update ---
if (isset($_POST['id']) && isset($_POST['final_disposal'])) {
    $id = intval($_POST['id']);
    $status = $_POST['final_disposal'];

    if ($status === 'Dispatched') {
        $stmt = $conn->prepare("UPDATE dispatches SET final_disposal=?, Final_Disposal_datetime=NOW() WHERE id=?");
    } else {
        $stmt = $conn->prepare("UPDATE dispatches SET final_disposal=?, Final_Disposal_datetime=NULL WHERE id=?");
    }
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    echo "success";
    exit;
}

// --- Fetch desk list from users table ---
$desks = [];
$deskQuery = $conn->query("SELECT DISTINCT desk FROM users WHERE desk IS NOT NULL AND desk != '' ORDER BY desk ASC");
if ($deskQuery) {
    while ($d = $deskQuery->fetch_assoc()) {
        $desks[] = $d['desk'];
    }
}

// --- Fetch agency list ---
$agencies = [];
$agencyQuery = $conn->query("SELECT DISTINCT from_agency FROM dispatches WHERE from_agency IS NOT NULL AND from_agency != '' ORDER BY from_agency ASC");
if ($agencyQuery) {
    while ($a = $agencyQuery->fetch_assoc()) {
        $agencies[] = $a['from_agency'];
    }
}

// --- Fetch letter categories ---
$letter_categories = [];
$categoryQuery = $conn->query("SELECT DISTINCT letter_category FROM dispatches WHERE letter_category IS NOT NULL AND letter_category != '' ORDER BY letter_category ASC");
if ($categoryQuery) {
    while ($c = $categoryQuery->fetch_assoc()) {
        $letter_categories[] = $c['letter_category'];
    }
}

// --- Filters ---
$where = [];

if (!empty($_GET['desk'])) {
    $desk = $conn->real_escape_string($_GET['desk']);
    $where[] = "entered_by IN (SELECT username FROM users WHERE desk='$desk')";
}

if (!empty($_GET['agency'])) {
    $agency = $conn->real_escape_string($_GET['agency']);
    $where[] = "from_agency='$agency'";
}

if (!empty($_GET['letter_category'])) {
    $cat = $conn->real_escape_string($_GET['letter_category']);
    $where[] = "letter_category='$cat'";
}

if (!empty($_GET['from_date']) && !empty($_GET['to_date'])) {
    $from = $conn->real_escape_string($_GET['from_date']);
    $to = $conn->real_escape_string($_GET['to_date']);
    $where[] = "letter_date BETWEEN '$from' AND '$to'";
} elseif (!empty($_GET['from_date'])) {
    $from = $conn->real_escape_string($_GET['from_date']);
    $where[] = "letter_date >= '$from'";
} elseif (!empty($_GET['to_date'])) {
    $to = $conn->real_escape_string($_GET['to_date']);
    $where[] = "letter_date <= '$to'";
}

// ✅ Status Filter
if (!empty($_GET['status']) && $_GET['status'] != 'All') {
    $status = $conn->real_escape_string($_GET['status']);
    $where[] = "final_disposal='$status'";
}

$whereSQL = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

// --- Main Query ---
$sql = "SELECT * FROM dispatches $whereSQL ORDER BY id DESC"; // Changed to ASC
$result = $conn->query($sql);

//$sql = "SELECT * FROM dispatches $whereSQL ORDER BY 
//CASE WHEN final_disposal='Pending' THEN 0 ELSE 1 END, id DESC";
//$result = $conn->query($sql);

// --- Count letters ---
$totalLetters = $conn->query("SELECT COUNT(*) AS total FROM dispatches")->fetch_assoc()['total'];
$totalPending = $conn->query("SELECT COUNT(*) AS c FROM dispatches WHERE final_disposal='Pending'")->fetch_assoc()['c'];
$totalDispatched = $conn->query("SELECT COUNT(*) AS c FROM dispatches WHERE final_disposal='Dispatched'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Dispatch - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Roboto',sans-serif; }
body { background: linear-gradient(135deg, #6dd5ed, #2193b0); min-height:100vh; display:flex; flex-direction:column; align-items:center; color:#333; font-size:12px; }

/* Navbar */
.navbar { width:100%; background-color:#007BFF; display:flex; justify-content:space-between; align-items:center; padding:12px 25px; box-shadow:0 4px 10px rgba(0,0,0,0.2); }
.navbar .logo { color: #fff; font-size:1.5rem; font-weight:bold; }
.navbar ul { list-style:none; display:flex; gap:16px; align-items:center; font-size:13px; }
.navbar li { position:relative; }
.navbar a { color:#fff; text-decoration:none; font-weight:500; padding:8px 12px; border-radius:6px; transition:0.3s; display:block; }
.navbar a:hover { background: #0056b3; }

/* Container */
.container {
  margin-top:50px;
  background: #fff;
  border-radius:12px;
  box-shadow:0 10px 25px rgba(0,0,0,0.15);
  width:98%;
  max-width:1600px;
  padding:20px;
  text-align:center;
  overflow-x:auto;
}
.container h2 { color: #007BFF; margin-bottom:10px; font-size:18px; }
.summary {
  display:flex;
  justify-content:center;
  gap:20px;
  margin-bottom:15px;
  font-size:13px;
}
.summary div {
  background:#007BFF;
  color:#fff;
  padding:6px 10px;
  border-radius:8px;
}

/* Filter Bar */
.filter-bar {
  display:flex;
  flex-wrap:wrap;
  justify-content:center;
  align-items:center;
  gap:10px;
  margin-bottom:15px;
  font-size:12px;
}
.filter-bar select, .filter-bar input {
  padding:4px 8px;
  border-radius:5px;
  border:1px solid #aaa;
}
.filter-bar button {
  padding:5px 10px;
  border:none;
  border-radius:5px;
  background: #007BFF;
  color: #fff;
  cursor:pointer;
  font-size:12px;
}
.filter-bar button:hover { background: #0056b3; }

/* Table */
table { width:100%; border-collapse:collapse; margin-top:10px; min-width:1000px; font-size:12px; }
thead { background: #007BFF; color: white; }
th, td { padding:6px 8px; text-align:center; border-bottom:1px solid #eee; }
tr:nth-child(even) { background: #f9f9f9; }
tr:hover { background: #77a6e4ff; }

/* Status */
.pending { color: #fff; background: #dc3545; padding:4px 8px; border-radius:5px; font-weight:600; }
.handed { color: #fff; background: #28a745; padding:4px 8px; border-radius:5px; font-weight:600; }

/* Buttons */
.action-btns a {
  padding:4px 6px;
  border-radius:5px;
  color:#fff;
  text-decoration:none;
  font-size:11px;
}
.edit-btn { background:#17a2b8; }
.delete-btn { background:#dc3545; }
.edit-btn:hover { background:#138496; }
.delete-btn:hover { background:#b02a37; }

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
    <li><a href="dispatch.php">Add Dispatch</a></li>
     <a href="task_letters.php">Add Task Assignments</a>
    <a href="report_out.php">Add Sent Letters</a>
    
  </ul>
</div>

<!-- Main container -->
<div class="container">
  <h2>Dispatch Records</h2>

  <!-- ✅ Summary Counts -->
  <div class="summary">
    <div>Total Letters: <?= $totalLetters ?></div>
    <div>Pending: <?= $totalPending ?></div>
    <div>Dispatched: <?= $totalDispatched ?></div>
  </div>

  <!-- ✅ Filter Form -->
  <form method="get" class="filter-bar">
    <label>Desk:</label>
    <select name="desk">
      <option value="">All</option>
      <?php foreach($desks as $d): ?>
        <option value="<?= htmlspecialchars($d) ?>" <?= (isset($_GET['desk']) && $_GET['desk']===$d)?'selected':'' ?>>
          <?= htmlspecialchars($d) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Category:</label>
    <select name="letter_category">
      <option value="">All</option>
      <?php foreach($letter_categories as $c): ?>
        <option value="<?= htmlspecialchars($c) ?>" <?= (isset($_GET['letter_category']) && $_GET['letter_category']===$c)?'selected':'' ?>>
          <?= htmlspecialchars($c) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Agency:</label>
    <select name="agency">
      <option value="">All</option>
      <?php foreach($agencies as $a): ?>
        <option value="<?= htmlspecialchars($a) ?>" <?= (isset($_GET['agency']) && $_GET['agency']===$a)?'selected':'' ?>>
          <?= htmlspecialchars($a) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Status:</label>
    <select name="status">
      <option value="All" <?= (isset($_GET['status']) && $_GET['status']==='All')?'selected':'' ?>>All</option>
      <option value="Pending" <?= (isset($_GET['status']) && $_GET['status']==='Pending')?'selected':'' ?>>Pending</option>
      <option value="Dispatched" <?= (isset($_GET['status']) && $_GET['status']==='Dispatched')?'selected':'' ?>>Dispatched</option>
    </select>

    <label>From:</label>
    <input type="date" name="from_date" value="<?= $_GET['from_date'] ?? '' ?>">
    <label>To:</label>
    <input type="date" name="to_date" value="<?= $_GET['to_date'] ?? '' ?>">

    <button type="submit">Apply Filters</button>
    <a href="view_dispatch.php" style="background:#6b0aac;color:#fff;padding:5px 10px;border-radius:5px;text-decoration:none;">Reset</a>
  </form>

  <!-- ✅ Data Table -->
  <table>
<thead>
  <tr>
    <th>ID</th>
    <th>Letter Ref</th>
    <th>Letter Date</th>
    <th>Dispatch Date</th>
    <th>CDR No</th>
    <th>Title</th>
    <th>Category</th>
    <th>From Agency</th>
    <th>Desk</th> <!-- ✅ NEW COLUMN -->
    <th>File</th>
    <th>Status</th>
    <th>Final Disposal Date/Time</th>
    <th>Actions</th>
  </tr>
</thead>
<tbody>
  <?php if($result && $result->num_rows>0): ?>
    <?php while($row = $result->fetch_assoc()): ?>
      <?php
        // 🔹 Find the desk of the user who entered this record
        $deskName = '';
        $deskQuery = $conn->query("SELECT desk FROM users WHERE username='".$conn->real_escape_string($row['entered_by'])."' LIMIT 1");
        if($deskQuery && $deskQuery->num_rows > 0){
          $deskName = $deskQuery->fetch_assoc()['desk'];
        } else {
          $deskName = '-';
        }
      ?>
      <tr>
        <td><?= htmlspecialchars($row['id']); ?></td>
        <td><?= htmlspecialchars($row['letter_ref']); ?></td>
        <td><?= htmlspecialchars($row['letter_date']); ?></td>
        <td><?= htmlspecialchars($row['dispatch_date']); ?></td>
        <td><?= htmlspecialchars($row['cdr_no']); ?></td>
        <td><?= htmlspecialchars($row['letter_title']); ?></td>
        <td><?= htmlspecialchars($row['letter_category']); ?></td>
        <td><?= htmlspecialchars($row['from_agency']); ?></td>
        <td><?= htmlspecialchars($deskName); ?></td> <!-- ✅ show desk -->
        <td>
          <?php if($row['file_path']): ?>
            <a href="<?= htmlspecialchars($row['file_path']); ?>" target="_blank">View</a>
          <?php else: ?> - <?php endif; ?>
        </td>
        <td>
          <?php if ($row['final_disposal'] === 'Dispatched'): ?>
            <span class="handed">Dispatched</span>
          <?php else: ?>
            <select class="status-select" data-id="<?= $row['id']; ?>">
              <option value="Pending" <?= $row['final_disposal']==='Pending'?'selected':''; ?>>Pending</option>
              <option value="Dispatched">Dispatched</option>
            </select>
          <?php endif; ?>
        </td>
        <td><?= $row['Final_Disposal_datetime'] ? date("Y-m-d H:i:s", strtotime($row['Final_Disposal_datetime'])) : '-'; ?></td>
        <td class="action-btns">
          <a href="edit_dispatch.php?id=<?= $row['id']; ?>" class="edit-btn">Edit</a>
          <?php if($role === 'admin'): ?>
            <a href="delete_dispatch.php?id=<?= $row['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure?');">Delete</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endwhile; ?>
  <?php else: ?>
    <tr><td colspan="15">No records found</td></tr>
  <?php endif; ?>
</tbody>
  </table>
</div>

<footer>
  &copy; <?= date("Y"); ?> Letter Dispatching System. All Rights Reserved.
</footer>

<script>
// Auto-update status using AJAX
document.querySelectorAll('.status-select').forEach(select => {
  select.addEventListener('change', function() {
    const id = this.dataset.id;
    const status = this.value;
    fetch('view_dispatch.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'id=' + id + '&final_disposal=' + encodeURIComponent(status)
    })
    .then(res => res.text())
    .then(data => {
      if (data.trim() === 'success') location.reload();
    });
  });
});
</script>

</body>
</html>
