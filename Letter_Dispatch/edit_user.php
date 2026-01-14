<?php
require "config.php";
requireAdmin();

$message = "";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: view_users.php");
    exit;
}
$id = intval($_GET['id']);

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: view_users.php");
    exit;
}

// Update user
if (isset($_POST['update_user'])) {
    $service_number = trim($_POST['service_number']);
    $rank = trim($_POST['rank']);
    $name_with_initial = trim($_POST['name_with_initial']);
    $unit = trim($_POST['unit']);
    $desk = trim($_POST['desk']);
    $desk_number = trim($_POST['desk_number']);
    $username = trim($_POST['username']);
    $role = in_array($_POST['role'] ?? 'user', ['admin', 'user']) ? $_POST['role'] : 'user';
    $password = trim($_POST['password']);

    if ($service_number === '' || $username === '') {
        $message = "❌ Please fill required fields.";
    } else {
        if ($password !== '') {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET service_number=?, rank=?, name_with_initial=?, unit=?, desk=?, desk_number=?, username=?, password=?, role=? WHERE id=?");
            $stmt->bind_param("sssssssssi", $service_number, $rank, $name_with_initial, $unit, $desk, $desk_number, $username, $hashedPassword, $role, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET service_number=?, rank=?, name_with_initial=?, unit=?, desk=?, desk_number=?, username=?, role=? WHERE id=?");
            $stmt->bind_param("ssssssssi", $service_number, $rank, $name_with_initial, $unit, $desk, $desk_number, $username, $role, $id);
        }

        $message = $stmt->execute() ? "✅ User updated successfully!" : "❌ Error: " . $conn->error;
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit User - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Roboto',sans-serif; }
body { background: linear-gradient(135deg,#6dd5ed,#2193b0); min-height:100vh; display:flex; flex-direction:column; align-items:center; color:#333; }

/* Navbar */
.navbar { width:100%; background-color:#007BFF; display:flex; justify-content:space-between; align-items:center; padding:12px 25px; box-shadow:0 4px 10px rgba(0,0,0,0.2); }
.navbar .logo { color:#fff; font-size:1.5rem; font-weight:bold; }
.navbar ul { list-style:none; display:flex; gap:16px; align-items:center; }
.navbar a { color:#fff; text-decoration:none; font-weight:500; padding:8px 12px; border-radius:6px; transition:0.3s; }
.navbar a:hover { background: #0056b3; }

/* Shared Container + Footer */
.container { margin-top:60px; background:#fff; border-radius:15px; box-shadow:0 10px 25px rgba(0,0,0,0.2); width:90%; max-width:900px; padding:30px; text-align:center; }
.container h2 { color:#007BFF; margin-bottom:12px; }
footer { margin-top:auto; padding:15px; color:#fff; text-align:center; width:100%; }

/* Form Layout */
.message { text-align:center; font-weight:500; margin-bottom:15px; color:#28a745; }
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; text-align:left; margin-top:15px; }
label { color:#333; font-weight:500; margin-bottom:5px; display:block; }
input, select {
  width:100%; padding:10px; border:1px solid #ccc; border-radius:8px;
  font-size:1rem; transition:.3s;
}
input:focus, select:focus { border-color:#007bff; outline:none; }
button {
  margin-top:20px; width:100%; padding:12px;
  background:#007bff; color:#fff; border:none; border-radius:8px;
  font-weight:600; cursor:pointer; transition:.3s;
}
button:hover { background: #0056b3; }
</style>
</head>
<body>

<!-- Navbar -->
<?php $role_now = $_SESSION['role'] ?? 'user'; ?>
<div class="navbar">
  <div class="logo">Letter Dispatching System</div>
  <ul>
    <li><a href="home.php">Home</a></li>
    <?php if ($role_now === 'admin'): ?>
      <li><a href="add_user.php">Add User</a></li>
      <li><a href="view_users.php">View Users</a></li>
    <?php endif; ?>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>

<!-- Main Container -->
<div class="container">
  <h2>Edit User</h2>
  <?php if ($message) echo "<div class='message'>" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</div>"; ?>

  <form method="POST" autocomplete="off">
    <div class="form-grid">
      <div><label>Service Number</label><input type="text" name="service_number" value="<?php echo htmlspecialchars($user['service_number']); ?>" required></div>
      <div><label>Rank</label><input type="text" name="rank" value="<?php echo htmlspecialchars($user['rank']); ?>" required></div>
      <div><label>Name with Initial</label><input type="text" name="name_with_initial" value="<?php echo htmlspecialchars($user['name_with_initial']); ?>" required></div>
      <div><label>Unit</label><input type="text" name="unit" value="<?php echo htmlspecialchars($user['unit']); ?>" required></div>

      <div>
        <label>Desk</label>
        <select name="desk" required>
          <option value="">-- Select Desk --</option>
          <?php
          $desks = ['Golf Desk','India Desk','Echo Desk','Oscar Desk','Zulo Desk','Quebec Desk'];
          foreach ($desks as $deskOption) {
              $selected = ($user['desk'] === $deskOption) ? 'selected' : '';
              echo "<option value='$deskOption' $selected>$deskOption</option>";
          }
          ?>
        </select>
      </div>

      <div><label>Desk Number</label><input type="text" name="desk_number" value="<?php echo htmlspecialchars($user['desk_number']); ?>"></div>
      <div><label>Username</label><input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required></div>
      <div><label>New Password (leave blank to keep current)</label><input type="password" name="password" placeholder="Enter new password"></div>
      <div>
        <label>Role</label>
        <select name="role">
          <option value="user" <?php echo ($user['role'] === 'user') ? 'selected' : ''; ?>>User</option>
          <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
        </select>
      </div>
    </div>

    <button type="submit" name="update_user">Update User</button>
  </form>
</div>

<footer>
  &copy; <?php echo date("Y"); ?> Letter Dispatching System. All Rights Reserved.
</footer>
</body>
</html>
