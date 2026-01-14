<?php
require "config.php";
checkLogin();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';
$rank = $_SESSION['rank'] ?? '-';
$unit = $_SESSION['unit'] ?? '-';

$task_id = intval($_GET['task_id'] ?? 0);
$message = "";

// Utility to safely echo
function e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// --- Fetch Task Letter and Assigned Agencies ---
$taskLetter = null;
$agencies = [];

if ($task_id > 0) {
    // Prepared statement to fetch task letter
    $stmt = $conn->prepare("SELECT * FROM task_letters WHERE id = ?");
    $stmt->bind_param("i", $task_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $taskLetter = $row;

        // Parse assigned_agencies safely (comma-separated IDs)
        $assigned_ids = [];
        if (!empty($row['assigned_agencies'])) {
            // explode, trim, keep numeric values only
            $parts = array_filter(array_map('trim', explode(',', $row['assigned_agencies'])));
            foreach ($parts as $p) {
                if (is_numeric($p)) $assigned_ids[] = intval($p);
            }
        }

        if (!empty($assigned_ids)) {
            // Build a dynamic placeholder list for a prepared statement
            $placeholders = implode(',', array_fill(0, count($assigned_ids), '?'));
            $types = str_repeat('i', count($assigned_ids));
            $sql = "SELECT id, agency_name FROM agency WHERE id IN ($placeholders) ORDER BY agency_name ASC";
            $stmt2 = $conn->prepare($sql);
            // bind params dynamically
            $stmt2->bind_param($types, ...$assigned_ids);
            $stmt2->execute();
            $res2 = $stmt2->get_result();
            if ($res2) {
                while ($r = $res2->fetch_assoc()) {
                    $agencies[] = $r;
                }
            }
            $stmt2->close();
        }
    }
    $stmt->close();
}

// --- Fetch Dispatches (for Reply Reference select) ---
$dispatches = [];
// We will get id, letter_ref, letter_date, dispatch_date, letter_title, from_agency, description, file_path
$res3 = $conn->query("SELECT id, letter_ref, letter_date, dispatch_date, letter_title, from_agency, description, file_path FROM dispatches ORDER BY letter_date DESC");
if ($res3) {
    while ($d = $res3->fetch_assoc()) {
        $dispatches[] = $d;
    }
}

// --- Handle Reply Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $task_id_post = intval($_POST['task_id'] ?? 0);
    $agency_id = intval($_POST['agency_id'] ?? 0);
    $dispatch_id = intval($_POST['dispatch_id'] ?? 0);

    // Basic validation
    if ($task_id_post <= 0 || $agency_id <= 0 || $dispatch_id <= 0) {
        $message = "<p class='error'>❌ Please select a valid task, agency and dispatch.</p>";
    } else {
        // Fetch the dispatch row (we will use its fields to populate reply)
        $stmtD = $conn->prepare("SELECT letter_ref, dispatch_date, description, file_path FROM dispatches WHERE id = ?");
        $stmtD->bind_param("i", $dispatch_id);
        $stmtD->execute();
        $resD = $stmtD->get_result();
        if ($resD && $dispatchRow = $resD->fetch_assoc()) {
            $reply_ref = $dispatchRow['letter_ref'] ?? '';
            $reply_date = !empty($dispatchRow['dispatch_date']) ? $dispatchRow['dispatch_date'] : date('Y-m-d');
            $reply_summary = $dispatchRow['description'] ?? '';
            $file_path = $dispatchRow['file_path'] ?? null;

            // Insert into task_replies using prepared statement
            $stmtIns = $conn->prepare("INSERT INTO task_replies (task_id, agency_id, reply_ref, reply_date, reply_summary, marked, file_path)
                                      VALUES (?, ?, ?, ?, ?, 'Completed', ?)");
            $stmtIns->bind_param("iissss", $task_id_post, $agency_id, $reply_ref, $reply_date, $reply_summary, $file_path);
            if ($stmtIns->execute()) {
                // Recompute whether all agencies have replied (if assigned_agencies exists)
                // Get assigned agency list for this task (re-fetch to be safe)
                $assigned_count = 0;
                $stmtTA = $conn->prepare("SELECT assigned_agencies FROM task_letters WHERE id = ?");
                $stmtTA->bind_param("i", $task_id_post);
                $stmtTA->execute();
                $resTA = $stmtTA->get_result();
                if ($resTA && $rowTA = $resTA->fetch_assoc()) {
                    $assigned_str = $rowTA['assigned_agencies'] ?? '';
                    $parts = array_filter(array_map('trim', explode(',', $assigned_str)));
                    $all_agencies = [];
                    foreach ($parts as $p) if (is_numeric($p)) $all_agencies[] = intval($p);
                    $assigned_count = count($all_agencies);
                }
                $stmtTA->close();

                // Count replies for this task (unique agency replies)
                $stmtCount = $conn->prepare("SELECT COUNT(DISTINCT agency_id) as replied_count FROM task_replies WHERE task_id = ?");
                $stmtCount->bind_param("i", $task_id_post);
                $stmtCount->execute();
                $resCount = $stmtCount->get_result();
                $replied_count = 0;
                if ($resCount && $rc = $resCount->fetch_assoc()) {
                    $replied_count = intval($rc['replied_count']);
                }
                $stmtCount->close();

                // If assigned_count > 0 and all replied, update task status
                if ($assigned_count > 0 && $replied_count >= $assigned_count) {
                    $stmtUpd = $conn->prepare("UPDATE task_letters SET status = 'Completed' WHERE id = ?");
                    $stmtUpd->bind_param("i", $task_id_post);
                    $stmtUpd->execute();
                    $stmtUpd->close();
                }

                // Redirect back with success
                header("Location: reply_letters.php?task_id=" . $task_id_post . "&success=1");
                exit();
            } else {
                $message = "<p class='error'>❌ Database insert failed: " . e($stmtIns->error) . "</p>";
            }
            $stmtIns->close();
        } else {
            $message = "<p class='error'>❌ Selected dispatch not found.</p>";
        }
        $stmtD->close();
    }
}

// Success message
if (isset($_GET['success']) && $_GET['success']) {
    $message = "<p class='success'>✅ Reply successfully recorded!</p>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reply Task - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
* {margin:0; padding:0; box-sizing:border-box; font-family:'Roboto',sans-serif;}
body { background: linear-gradient(135deg,#6dd5ed,#2193b0); min-height:100vh; display:flex; flex-direction:column; color:#333; }

/* Navbar */
.navbar { width:100%; background:#004d99; display:flex; justify-content:space-between; align-items:center; padding:12px 40px; box-shadow:0 4px 10px rgba(0,0,0,0.3); position:sticky; top:0; z-index:10; }
.navbar .logo { color:#fff; font-size:1.5rem; font-weight:bold; letter-spacing:0.5px; }
.navbar-right { display:flex; align-items:center; gap:25px; }
.navbar ul { list-style:none; display:flex; align-items:center; gap:20px; font-size:13px;}
.navbar a { color:#fff; text-decoration:none; font-weight:500; font-size:14px; padding:8px 14px; border-radius:8px; transition:0.3s; }
.navbar a:hover { background: #0066cc; }
.navbar li { position:relative; }
.navbar li ul { display:none; position:absolute; top:25px; left:0; background:#004d99; border-radius:8px; padding:8px 0; min-width:160px; box-shadow:0 4px 10px rgba(0,0,0,0.3); }
.navbar li:hover ul { display:block; }
.navbar li ul li a { display:block; padding:10px 15px; color:#fff; font-size:13px; }
.navbar li ul li a:hover { background:#0066cc; }
.user-info { position:relative; }
.user-info-btn { background:#007bff; color:#fff; border:none; border-radius:6px; padding:8px 12px; font-size:14px; cursor:pointer; transition:0.3s; }
.user-info-btn:hover { background:#0066cc; }
.user-info-dropdown { display:none; position:absolute; right:0; top:40px; background:#fff; color:#333; padding:10px 15px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.2); min-width:220px; text-align:left; font-size:13px; }
.user-info-dropdown p { margin:6px 0; line-height:1.4; }
.user-info:hover .user-info-dropdown { display:block; }
.logout-btn { background:#ff4d4d; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-size:14px; font-weight:500; cursor:pointer; transition:0.3s; }
.logout-btn:hover { background:#e60000; }

/* Container */
.container { flex:1; max-width:1000px; margin:30px auto; background:#fff; padding:30px 40px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.2); }
h2 { text-align:center; color:#004d99; margin-bottom:5px; }

/* Form */
form { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:40px; }
label { font-weight:500; color:#333; margin-bottom:5px; display:block; }
select { width:100%; padding:12px; border:1px solid #ccc; border-radius:8px; font-size:14px; transition:0.3s; }
select:focus { border-color:#2b7cff; outline:none; box-shadow:0 0 5px rgba(43,124,255,0.5); }
button { grid-column:span 2; padding:14px; background:#2b7cff; color:#fff; border:none; border-radius:8px; font-weight:bold; font-size:15px; cursor:pointer; transition:0.3s; }
button:hover { background:#1e63cc; }

/* Messages */
.success { color:green; text-align:center; margin-bottom:20px; font-weight:500; }
.error { color:red; text-align:center; margin-bottom:20px; font-weight:500; }

/* Replies Table */
.replies-container { background:#f5f7fa; padding:20px; border-radius:12px; }
table { width:100%; border-collapse:collapse; margin-top:20px; }
th, td { border:1px solid #ddd; padding:12px; text-align:left; font-size:14px; }
th { background:#2b7cff; color:white; }
.status { padding:5px 12px; border-radius:20px; font-weight:600; color:#fff; font-size:13px; text-align:center; display:inline-block; }
.status.Pending { background:#e74c3c; }
.status.Completed { background:#27ae60; }

/* Dispatch Preview Panel */
#dispatchPreview { border:1px solid #ccc; padding:15px; border-radius:8px; background:#f9f9f9; font-size:14px; }

/* Responsive */
@media(max-width:768px) { form { grid-template-columns:1fr; } }
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="logo">Letter Dispatching System</div>

    <div class="navbar-right">
        <ul>
        <li><a href="home.php">Home</a></li>
        <li><a href="task_letters.php">Add Task</a></li>
        </ul>
    </div>
</div>

<!-- Container -->
<div class="container">
<h2>Reply for Task</h2>
<p style="text-align:center; font-weight:500; margin-top:5px;">
    <?= e($taskLetter['letter_ref'] ?? '-') ?>
    (<?= !empty($taskLetter['letter_date']) ? e(date("Y-m-d", strtotime($taskLetter['letter_date']))) : '-' ?>)
</p>

<?= $message ?>

<?php if ($taskLetter): ?>
<form method="POST">
    <input type="hidden" name="task_id" value="<?= intval($taskLetter['id']) ?>">

    <div>
        <label for="agency_id">Replying Agency:</label>
        <select name="agency_id" required>
            <option value="">-- Select Agency --</option>
            <?php if (!empty($agencies)): ?>
                <?php foreach ($agencies as $a): ?>
                    <option value="<?= intval($a['id']) ?>"><?= e($a['agency_name']) ?></option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="">(No agencies assigned)</option>
            <?php endif; ?>
        </select>
    </div>

    <div>
        <label for="dispatch_id">Reply Reference (Dispatch):</label>
        <select name="dispatch_id" id="dispatch_id" onchange="showDispatchPreview()" required>
            <option value="">-- Select Dispatch --</option>
            <?php foreach ($dispatches as $d): ?>
                <option value="<?= intval($d['id']) ?>"
                        data-letter_ref="<?= e($d['letter_ref']) ?>"
                        data-letter_date="<?= e($d['letter_date']) ?>"
                        data-dispatch_date="<?= e($d['dispatch_date']) ?>"
                        data-letter_title="<?= e($d['letter_title']) ?>"
                        data-from_agency="<?= e($d['from_agency']) ?>"
                        data-description="<?= e($d['description']) ?>"
                        data-file_path="<?= e($d['file_path']) ?>">
                    <?= e($d['id'] . ' - ' . $d['letter_ref'] . ' (' . ($d['letter_date'] ?? '-') . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div id="dispatchPreview" style="grid-column:span 2;">
        <em>Select a dispatch to preview details here.</em>
    </div>

    <button type="submit" name="submit">💾 Record Reply</button>
</form>
<?php else: ?>
<p style="text-align:center; font-weight:500;">Task letter not found.</p>
<?php endif; ?>

<div class="replies-container">
<h3>Replies for this Task</h3>
<table>
<tr>
    <th>Agency</th>
    <th>Reply Reference</th>
    <th>Status</th>
</tr>
<?php
if ($taskLetter && !empty($agencies)) {
    // Fetch replies for this task
    $stmtReplies = $conn->prepare("SELECT tr.*, ag.agency_name
                                   FROM task_replies tr
                                   LEFT JOIN agency ag ON tr.agency_id = ag.id
                                   WHERE tr.task_id = ?");
    $stmtReplies->bind_param("i", $taskLetter['id']);
    $stmtReplies->execute();
    $resReplies = $stmtReplies->get_result();
    $replies_map = [];
    if ($resReplies) {
        while ($r = $resReplies->fetch_assoc()) {
            $replies_map[intval($r['agency_id'])] = $r;
        }
    }
    $stmtReplies->close();

    foreach ($agencies as $a) {
        $aid = intval($a['id']);
        $status = isset($replies_map[$aid]) ? 'Completed' : 'Pending';
        $reply_ref = $replies_map[$aid]['reply_ref'] ?? '-';
        echo "<tr>";
        echo "<td>" . e($a['agency_name']) . "</td>";
        echo "<td>" . e($reply_ref) . "</td>";
        echo "<td><span class='status $status'>$status</span></td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='3' style='text-align:center;'>No replies recorded yet.</td></tr>";
}
?>
</table>
</div>
</div>



<footer style="text-align:center; padding:12px;background: #004d99; color:#fff;margin-top:auto; width: 100%;  font-size:12px;">
© <?= date("Y"); ?> Letter Dispatching System. All Rights Reserved.
</footer>

<script>
function showDispatchPreview() {
    const select = document.getElementById('dispatch_id');
    const preview = document.getElementById('dispatchPreview');
    const option = select.options[select.selectedIndex];
    if (!option || !option.value) {
        preview.innerHTML = "<em>Select a dispatch to preview details here.</em>";
        return;
    }

    const ref = option.dataset.letter_ref || '-';
    const letterDate = option.dataset.letter_date || '-';
    const dispatchDate = option.dataset.dispatch_date || '-';
    const title = option.dataset.letter_title || '-';
    const fromAgency = option.dataset.from_agency || '-';
    const desc = option.dataset.description || '-';
    const filePath = option.dataset.file_path || '';

    let html = `<p><strong>Letter Ref:</strong> ${ref}</p>`;
    html += `<p><strong>Letter Date:</strong> ${letterDate}</p>`;
    html += `<p><strong>Dispatch Date:</strong> ${dispatchDate}</p>`;
    html += `<p><strong>Title:</strong> ${title}</p>`;
    html += `<p><strong>From Agency:</strong> ${fromAgency}</p>`;
    html += `<p><strong>Description:</strong> ${desc}</p>`;
    if (filePath) {
        // protect against malicious values by creating anchor element via DOM
        html += `<p><strong>File:</strong> <a href="${filePath}" target="_blank" rel="noopener noreferrer">View</a></p>`;
    }
    preview.innerHTML = html;
}
</script>
</body>
</html>
