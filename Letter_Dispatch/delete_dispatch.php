<?php
require "config.php";
checkLogin();

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Check if record exists
    $check = $conn->prepare("SELECT id FROM dispatches WHERE id=?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // Delete record
        $stmt = $conn->prepare("DELETE FROM dispatches WHERE id=?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo "<script>alert('Record deleted successfully!');window.location='view_dispatch.php';</script>";
            exit;
        } else {
            echo "<script>alert('Error deleting record!');window.location='view_dispatch.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Record not found!');window.location='view_dispatch.php';</script>";
        exit;
    }
} else {
    echo "<script>alert('Invalid record ID!');window.location='view_dispatch.php';</script>";
    exit;
}
?>
