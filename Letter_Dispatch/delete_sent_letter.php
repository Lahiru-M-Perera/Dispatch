<?php
require "config.php";
checkLogin();

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // 1. Get file path to delete the physical file
    $stmt = $conn->prepare("SELECT file_path FROM sent_letters WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($file_path);
    $stmt->fetch();
    $stmt->close();

    // 2. Delete file from folder
    if (!empty($file_path) && file_exists($file_path)) {
        unlink($file_path);
    }

    // 3. Delete record from database
    $del = $conn->prepare("DELETE FROM sent_letters WHERE id = ?");
    $del->bind_param("i", $id);
    
    if ($del->execute()) {
        $_SESSION['flash_msg'] = "✅ Letter deleted successfully.";
    } else {
        $_SESSION['flash_msg'] = "❌ Error deleting record.";
    }
    $del->close();
}

header("Location: report_out.php"); // Or the name of your main page
exit;