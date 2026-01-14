<?php
require "config.php";
checkLogin();

$id = intval($_GET['id'] ?? 0);
$message = "";

// --- Fetch record ---
$stmt = $conn->prepare("SELECT * FROM dispatches WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();

if (!$record) {
    echo "<script>alert('Record not found!');window.location='view_dispatch.php';</script>";
    exit;
}

// --- Fetch Agencies for Dropdown ---
$agencies = [];
$res = $conn->query("SELECT agency_name FROM agency ORDER BY agency_name ASC");
while ($row = $res->fetch_assoc()) {
    $agencies[] = $row['agency_name'];
}

// --- Letter Categories (Static List) ---
$categories = ['INFO', 'MISR'];

// --- Handle form submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $letter_ref = $_POST['letter_ref'];
    $letter_date = $_POST['letter_date'];
    $dispatch_date = $_POST['dispatch_date'];
    $cdr_no = $_POST['cdr_no'];
    $letter_title = $_POST['letter_title'];
    $letter_category = $_POST['letter_category'];
    $from_agency = $_POST['from_agency'];
    $final_disposal = $_POST['final_disposal'] ?? null;

    $stmt = $conn->prepare("UPDATE dispatches SET 
        letter_ref=?, letter_date=?, dispatch_date=?, cdr_no=?, letter_title=?, 
        letter_category=?, from_agency=?, final_disposal=? 
        WHERE id=?");
    $stmt->bind_param("ssssssssi", $letter_ref, $letter_date, $dispatch_date, $cdr_no, 
        $letter_title, $letter_category, $from_agency, $final_disposal, $id);
    if ($stmt->execute()) {
        echo "<script>alert('Record updated successfully!');window.location='view_dispatch.php';</script>";
        exit;
    } else {
        $message = "Error updating record.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Dispatch - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body {
  font-family: 'Roboto', sans-serif;
  background: linear-gradient(135deg, #6dd5ed, #2193b0);
  display:flex; justify-content:center; align-items:center;
  height:100vh; margin:0;
}
.form-container {
  background:#fff; padding:30px; border-radius:12px;
  box-shadow:0 10px 25px rgba(0,0,0,0.15);
  width:400px;
}
h2 {
  text-align:center; color:#007BFF; margin-bottom:20px;
}
form label {
  display:block; margin-top:10px; font-weight:500;
}
form input, form select {
  width:100%; padding:8px; margin-top:5px;
  border:1px solid #ccc; border-radius:6px;
}
button {
  margin-top:20px; width:100%; padding:10px;
  border:none; background:#007BFF; color:white;
  border-radius:6px; font-size:15px; cursor:pointer;
}
button:hover { background:#0056b3; }
a.cancel {
  display:block; text-align:center; margin-top:10px;
  text-decoration:none; color:#333; font-weight:500;
}
a.cancel:hover { color:#007BFF; }
.message { color:red; text-align:center; margin-bottom:10px; }
</style>
</head>
<body>

<div class="form-container">
  <h2>Edit Dispatch</h2>
  <?php if($message): ?><div class="message"><?= htmlspecialchars($message); ?></div><?php endif; ?>
  <form method="post">
    <label>Letter Ref:</label>
    <input type="text" name="letter_ref" value="<?= htmlspecialchars($record['letter_ref']); ?>" required>

    <label>Letter Date:</label>
    <input type="date" name="letter_date" value="<?= htmlspecialchars($record['letter_date']); ?>" required>

    <label>Dispatch Date:</label>
    <input type="date" name="dispatch_date" value="<?= htmlspecialchars($record['dispatch_date']); ?>">

    <label>CDR No:</label>
    <input type="text" name="cdr_no" value="<?= htmlspecialchars($record['cdr_no']); ?>">

    <label>Title:</label>
    <input type="text" name="letter_title" value="<?= htmlspecialchars($record['letter_title']); ?>">

    <label>Category:</label>
    <select name="letter_category" required>
      <option value="">Select Category</option>
      <?php foreach($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat); ?>" <?= ($record['letter_category'] == $cat ? 'selected' : ''); ?>>
          <?= htmlspecialchars($cat); ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>From Agency:</label>
    <select name="from_agency" required>
      <option value="">Select Agency</option>
      <?php foreach($agencies as $agency): ?>
        <option value="<?= htmlspecialchars($agency); ?>" <?= ($record['from_agency'] == $agency ? 'selected' : ''); ?>>
          <?= htmlspecialchars($agency); ?>
        </option>
      <?php endforeach; ?>
    </select>

    <button type="submit">Update</button>
    <a href="view_dispatch.php" class="cancel">Cancel</a>
  </form>
</div>

</body>
</html>
