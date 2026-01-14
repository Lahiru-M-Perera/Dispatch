<?php
require "config.php";
checkLogin();

/* ---------------- SESSION DATA ---------------- */
$username = $_SESSION['username'] ?? 'User';
$user_id  = $_SESSION['user_id'] ?? 0;
$role     = $_SESSION['role'] ?? 'user';

$id = $_GET['id'] ?? 0;

/* ---------------- FETCH EXISTING DATA ---------------- */
$stmt = $conn->prepare("SELECT * FROM sent_letters WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if (!$data) {
    die("Letter not found.");
}

/* ---------------- FETCH DROPDOWN DATA ---------------- */
$receivers = $conn->query("SELECT agency_name FROM agency ORDER BY agency_name");

/* ---------------- UPDATE LOGIC ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $new_ref     = str_replace(' ', '', $_POST['letter_ref'] ?? '');
    $letter_date = $_POST['letter_date'] ?? '';
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $receiver    = trim($_POST['receiver'] ?? '');
    $comment     = trim($_POST['comment'] ?? '');

    /* ---------- DUPLICATE CHECK ---------- */
    if ($new_ref !== $data['letter_ref']) {
        $check = $conn->prepare("SELECT id FROM sent_letters WHERE letter_ref=? AND id!=?");
        $check->bind_param("si", $new_ref, $id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "⚠️ The Reference Number <b>$new_ref</b> already exists.";
        }
        $check->close();
    }

    /* ---------- UPDATE ---------- */
    if (!isset($error)) {
        $upd = $conn->prepare("
            UPDATE sent_letters 
            SET letter_ref=?, letter_date=?, title=?, description=?, receiver=?, comment=?
            WHERE id=?
        ");
        $upd->bind_param(
            "ssssssi",
            $new_ref,
            $letter_date,
            $title,
            $description,
            $receiver,
            $comment,
            $id
        );

        if ($upd->execute()) {
            $_SESSION['flash_msg'] = "✅ Letter updated successfully (Ref: $new_ref)";
            header("Location: report_out.php");
            exit;
        }
        $upd->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Sent Letter</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Roboto',sans-serif;}
body{
    background:linear-gradient(135deg,#6dd5ed,#2193b0);
    min-height:100vh;
}

/* ---------- NAVBAR ---------- */
.navbar{
    background: #007BFF;
    padding:12px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.navbar .logo{
    color: #fff;
    font-size:1.5rem;
    font-weight:bold;
}
.navbar ul{
    list-style:none;
    display:flex;
    gap:16px;
}
.navbar a{
    color: #fff;
    text-decoration:none;
    padding:10px 14px;
    border-radius:6px;
}
.navbar a:hover{
    background: #0056b3;
}

/* ---------- EDIT CONTAINER ---------- */
.edit-container{
    background:#fff;
    width:100%;
    max-width:600px;
    margin:30px auto;
    padding:30px;
    border-radius:15px;
    box-shadow:0 10px 25px rgba(0,0,0,0.2);
}

h2{
    text-align:center;
    margin-bottom:20px;
    color:#333;
}

label{
    display:block;
    margin-top:15px;
    font-weight:700;
    color:#007BFF;
    font-size:13px;
    text-transform:uppercase;
}

input, select, textarea{
    width:100%;
    padding:12px;
    border:1px solid #ddd;
    border-radius:8px;
    margin-top:5px;
    font-size:15px;
}

textarea{
    height:80px;
    resize:vertical;
}

.error-msg{
    background:#f8d7da;
    color:#721c24;
    padding:10px;
    border-radius:8px;
    margin-bottom:15px;
    border:1px solid #f5c6cb;
    font-size:14px;
}

.btn-group{
    margin-top:25px;
    display:flex;
    flex-direction:column;
    gap:10px;
}

button{
    padding:12px;
    background:#007BFF;
    color:#fff;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-weight:bold;
    font-size:16px;
}

button:hover{
    background:#0056b3;
}

.cancel-link{
    text-align:center;
    text-decoration:none;
    color:#666;
    font-size:14px;
}
</style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="logo">Letter Dispatching System</div>
    <ul>
        <li><a href="home.php">Home</a></li>
        <li><a href="dispatch.php">Dispatch</a></li>
        <li><a href="report_out.php">Sent Letters</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</div>

<!-- EDIT FORM -->
<div class="edit-container">
    <h2>Edit Sent Letter</h2>

    <?php if (isset($error)): ?>
        <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Letter Reference</label>
        <input type="text" name="letter_ref"
               value="<?= htmlspecialchars($data['letter_ref']) ?>"
               oninput="this.value=this.value.replace(/\s+/g,'')"
               required>

        <label>Letter Date</label>
        <input type="date" name="letter_date" value="<?= $data['letter_date'] ?>" required>

        <label>Title</label>
        <input type="text" name="title" value="<?= htmlspecialchars($data['title']) ?>" required>

        <label>Receiver</label>
        <select name="receiver" required>
            <?php while($r = $receivers->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($r['agency_name']) ?>"
                    <?= ($r['agency_name']==$data['receiver'])?'selected':'' ?>>
                    <?= htmlspecialchars($r['agency_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Description</label>
        <textarea name="description"><?= htmlspecialchars($data['description']) ?></textarea>

        <label>Comment</label>
        <textarea name="comment"><?= htmlspecialchars($data['comment']) ?></textarea>

        <div class="btn-group">
            <button type="submit">Update All Changes</button>
            <a href="report_out.php" class="cancel-link">Cancel and Go Back</a>
        </div>
    </form>
</div>

</body>
</html>
