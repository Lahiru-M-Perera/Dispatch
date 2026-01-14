<?php
require "config.php";

$message = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $message = "❌ Please enter username and password.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verify hashed password
            if (password_verify($password, $user['password'])) {
                // set sessions
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                $_SESSION['rank'] = $user['rank'] ?? '';
                $_SESSION['name_with_initial'] = $user['name_with_initial'] ?? '';
                $_SESSION['unit'] = $user['unit'] ?? '';

                header("Location: home.php");
                exit();
            } else {
                $message = "❌ Incorrect password.";
            }
        } else {
            $message = "❌ User not found.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - Letter Dispatching System</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* keep your existing styles (same as earlier) */
* { margin:0; padding:0; box-sizing:border-box; font-family:'Roboto',sans-serif; }
body {
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background: linear-gradient(135deg,#43cea2,#185a9d);
    overflow-x:hidden;
}
.login-container {
    background:#fff;
    padding:40px 30px;
    border-radius:15px;
    box-shadow:0 10px 30px rgba(0,0,0,0.2);
    width:100%;
    max-width:400px;
    text-align:center;
}
.login-container h2 { color:#007BFF; font-size:2rem; margin-bottom:30px; }
.message { color:#d32f2f; margin-bottom:15px; text-align:center; font-weight:bold; }
.input-group { position:relative; margin-bottom:25px; }
.input-group input { width:100%; padding:12px; border-radius:8px; border:1px solid #ccc; font-size:1rem; transition:0.3s; }
.input-group input:focus { border-color:#007BFF; outline:none; }
.input-group label { position:absolute; top:50%; left:12px; transform:translateY(-50%); background:#fff; padding:0 5px; color:#999; font-size:0.9rem; pointer-events:none; transition:0.3s; }
.input-group input:focus + label, .input-group input:not(:placeholder-shown) + label { top:-10px; font-size:0.75rem; color:#007BFF; }
.login-container button { width:100%; padding:12px; border:none; border-radius:8px; background:#007BFF; color:white; font-weight:bold; font-size:1rem; cursor:pointer; margin-top:10px; transition:0.3s; }
.login-container button:hover { background:#0056b3; transform:translateY(-2px); }
</style>
</head>
<body>
<div class="login-container">
    <h2>Letter Dispatching System</h2>
    <?php if ($message) echo "<div class='message'>".safeEcho($message)."</div>"; ?>
    <form method="POST" autocomplete="off">
        <div class="input-group">
            <input type="text" name="username" placeholder=" " required>
            <label>Username</label>
        </div>
        <div class="input-group">
            <input type="password" name="password" placeholder=" " required>
            <label>Password</label>
        </div>
        <button type="submit" name="login">Login</button>
    </form>
</div>
</body>
</html>
