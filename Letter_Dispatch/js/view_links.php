<?php
require "config.php";
checkLogin();

$id = $_GET['id'] ?? 0;

// Fetch the Sent Letter and JOIN with Dispatch and Task tables
// Adjust table names/column names if they differ in your database
$query = "SELECT s.*, 
          d.letter_ref as dispatch_ref, d.letter_date as dispatch_date,
          t.letter_ref as task_ref, t.letter_date as task_date
          FROM sent_letters s
          LEFT JOIN dispatches d ON s.dispatch_id = d.id
          LEFT JOIN task_letters t ON s.task_letter_id = t.id
          WHERE s.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) { die("Record not found."); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Letter Link Summary - <?= $data['letter_ref'] ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* --- Standard Design --- */
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Roboto',sans-serif;}
        body{ background:linear-gradient(135deg,#6dd5ed,#2193b0); min-height:100vh; padding: 20px; }
        
        .navbar { background:#007BFF; padding:12px 25px; display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px; border-radius: 8px; }
        .navbar .logo { color:#fff; font-weight:bold; text-decoration:none; }
        
        .container { background:#fff; width:100%; max-width:900px; margin:0 auto; padding:40px; border-radius:15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        
        /* --- Link Flow Visualization --- */
        .flow-container { display: flex; justify-content: space-between; align-items: center; margin: 40px 0; position: relative; }
        .flow-step { background: #f8f9fa; border: 2px solid #007BFF; padding: 15px; border-radius: 10px; width: 30%; text-align: center; z-index: 2; }
        .flow-step h4 { color: #007BFF; font-size: 12px; text-transform: uppercase; margin-bottom: 5px; }
        .flow-step p { font-weight: bold; font-size: 14px; }
        .line { position: absolute; top: 50%; left: 10%; right: 10%; height: 2px; background: #ddd; z-index: 1; }

        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px; }
        .detail-item label { font-weight: bold; color: #666; font-size: 12px; display: block; }
        .detail-item span { font-size: 16px; color: #333; }

        /* --- PDF/PRINT STYLES --- */
        @media print {
            body { background: none; padding: 0; }
            .navbar, .btn-print { display: none !important; }
            .container { box-shadow: none; width: 100%; max-width: 100%; margin: 0; border: 1px solid #eee; }
            .flow-step { border: 1px solid #000; }
        }

        .btn-print { 
            background: #28a745; color: white; padding: 12px 25px; border: none; 
            border-radius: 8px; cursor: pointer; font-weight: bold; margin-bottom: 20px; display: inline-block; text-decoration: none;
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="report_out.php" class="logo"><i class="fas fa-arrow-left"></i> Back to List</a>
    <div style="color: white; font-weight: bold;">Letter Linkage Report</div>
</nav>

<div style="text-align: center;">
    <button onclick="window.print()" class="btn-print"><i class="fas fa-file-pdf"></i> Generate PDF / Print</button>
</div>

<div class="container">
    <h2 style="text-align:center; margin-bottom: 10px;">Letter Relationship Summary</h2>
    <p style="text-align:center; color: #666;">Generated on: <?= date('d M Y, H:i') ?></p>

    <div class="flow-container">
        <div class="line"></div>
        <div class="flow-step">
            <h4>Incoming Dispatch</h4>
            <p><?= $data['dispatch_ref'] ?: 'N/A' ?></p>
        </div>
        <div class="flow-step">
            <h4>Task Reference</h4>
            <p><?= $data['task_ref'] ?: 'N/A' ?></p>
        </div>
        <div class="flow-step" style="background: #e7f3ff;">
            <h4>Sent Letter (Out)</h4>
            <p><?= $data['letter_ref'] ?></p>
        </div>
    </div>

    <div class="details-grid">
        <div class="detail-item">
            <label>Subject / Title</label>
            <span><?= htmlspecialchars($data['title']) ?></span>
        </div>
        <div class="detail-item">
            <label>Receiver Agency</label>
            <span><?= htmlspecialchars($data['receiver']) ?></span>
        </div>
        <div class="detail-item">
            <label>Sent Date</label>
            <span><?= $data['letter_date'] ?></span>
        </div>
        <div class="detail-item">
            <label>Status</label>
            <span style="color: green; font-weight: bold;">COMPLETED</span>
        </div>
        <div class="detail-item" style="grid-column: span 2;">
            <label>Description / Description</label>
            <p style="background: #f9f9f9; padding: 10px; border-radius: 5px; margin-top: 5px;">
                <?= nl2br(htmlspecialchars($data['description'])) ?>
            </p>
        </div>
    </div>

    <div style="margin-top: 50px; display: flex; justify-content: space-between; border-top: 1px dashed #ccc; padding-top: 20px;">
        <div style="text-align: center; width: 200px;">
            <p style="font-size: 12px;">Prepared By</p>
            <br><br>
            <p>___________________</p>
            <p style="font-size: 14px; font-weight: bold;"><?= htmlspecialchars($username) ?></p>
        </div>
        <div style="text-align: center; width: 200px;">
            <p style="font-size: 12px;">Authorized Signature</p>
            <br><br>
            <p>___________________</p>
            <p style="font-size: 14px; font-weight: bold;">Office Seal</p>
        </div>
    </div>
</div>

</body>
</html>