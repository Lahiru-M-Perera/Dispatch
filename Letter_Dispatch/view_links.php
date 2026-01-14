<?php
require "config.php";
checkLogin();

$id = (int)($_GET['id'] ?? 0);
$username = $_SESSION['username'] ?? 'User';

/* 1. FETCH SENT LETTER */
$stmt = $conn->prepare("SELECT * FROM sent_letters WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$sent = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$sent) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>Record Not Found</h2></div>");
}

/* 2. FETCH DISPATCHES VIA JUNCTION TABLE */
$dispatches = [];
$stmt = $conn->prepare("
    SELECT d.* FROM sent_letter_dispatches sld
    JOIN dispatches d ON d.id = sld.dispatch_id
    WHERE sld.sent_letter_id = ?
    ORDER BY d.letter_date DESC
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $dispatches[] = $row;
}
$stmt->close();

/* 3. FETCH TASK LETTERS VIA JUNCTION TABLE */
$tasks = [];
$stmt = $conn->prepare("
    SELECT t.* FROM sent_letter_task_letters slt
    JOIN task_letters t ON t.id = slt.task_letter_id
    WHERE slt.sent_letter_id = ?
    ORDER BY t.letter_date DESC
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $tasks[] = $row;
}
$stmt->close();

/* 4. PROCESS AGENCY DATA FROM TASK LETTERS - FIXED VERSION */
$all_agencies = [];
$pending_agencies = [];
$replied_agencies = [];

foreach($tasks as $task) {
    $task_id = $task['id'];
    
    if (!empty($task['assigned_agencies'])) {
        $agencies = explode(',', $task['assigned_agencies']);
        
        // Get agencies that have replied for this task
        $replied_agencies_for_task = [];
        $reply_stmt = $conn->prepare("SELECT DISTINCT agency_id FROM task_replies WHERE task_id = ?");
        $reply_stmt->bind_param("i", $task_id);
        $reply_stmt->execute();
        $reply_result = $reply_stmt->get_result();
        while($reply = $reply_result->fetch_assoc()) {
            $replied_agencies_for_task[] = $reply['agency_id'];
        }
        $reply_stmt->close();
        
        foreach($agencies as $agency_id) {
            $agency_id = trim($agency_id);
            if (!empty($agency_id)) {
                // Get agency name from database
                $agency_stmt = $conn->prepare("SELECT agency_name FROM agency WHERE id = ?");
                $agency_stmt->bind_param("i", $agency_id);
                $agency_stmt->execute();
                $agency_stmt->bind_result($agency_name);
                
                if ($agency_stmt->fetch()) {
                    $agency_name = cleanAgencyName($agency_name);
                    $all_agencies[] = $agency_name;
                    
                    // Check if this agency has replied
                    if (!in_array($agency_id, $replied_agencies_for_task)) {
                        $pending_agencies[] = $agency_name;
                    } else {
                        $replied_agencies[] = $agency_name;
                    }
                }
                $agency_stmt->close();
            }
        }
    }
}

$all_agencies = array_unique($all_agencies);
sort($all_agencies);
$pending_agencies = array_unique($pending_agencies);
$replied_agencies = array_unique($replied_agencies);

/**
 * Clean and format agency names
 * Updated to match your agency names
 */
function cleanAgencyName($agency) {
    $agency = trim($agency);
    
    if (is_numeric($agency)) {
        $num = intval($agency);
        
        // Match your database agency names
        if ($num == 1) return "1 MIC";
        if ($num == 2) return "2 MIC";
        if ($num == 3) return "3 (V) MIC";
        if ($num == 4) return "4 MIC";
        if ($num == 5) return "5 MIC";
        if ($num == 6) return "6 (V) MIC";
        if ($num == 7) return "7 MIC";
        if ($num == 8) return "8 MIC";
        if ($num == 9) return "NID";
        if ($num == 10) return "MOD";
        if ($num == 11) return "SIS";
        
        // Default for other numbers
        return $num . " MIC";
    }
    
    // If it already contains letters, just return as-is
    return $agency;
}

// Format agencies with proper numbering
$formatted_agencies = [];
foreach($all_agencies as $agency) {
    // Extract number from agency name for ordering
    preg_match('/\d+/', $agency, $matches);
    $number = $matches[0] ?? 0;
    $formatted_agencies[$number] = $agency;
}

// Sort by number
ksort($formatted_agencies);

// Format with numbers (1: 1 MIC, 2: 2 MIC, etc.)
$final_agencies = [];
$counter = 1;
foreach($formatted_agencies as $agency) {
    $final_agencies[] = $counter . '. ' . $agency;
    $counter++;
}

// Format pending agencies - only those that haven't replied
$formatted_pending = [];
$pending_counter = 1;
foreach($pending_agencies as $agency) {
    $formatted_pending[] = $pending_counter . '. ' . $agency;
    $pending_counter++;
}

$dispatch_count = count($dispatches);
$task_count = count($tasks);
$max_rows = max($dispatch_count, $task_count, 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Letter Linkage Report | <?= htmlspecialchars($sent['letter_ref']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 0.5cm;
        }
        
        :root { 
            --primary: #1a237e; 
            --secondary: #0d47a1;
            --light-blue: #e8f4ff;
            --border: #d1d9e6;
            --header-bg: #f8f9fa;
            --danger: #c62828;
            --success: #2e7d32;
            --warning: #ff9800;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        
        body {
            background: #f5f7f9;
            padding: 20px;
            font-size: 10px;
            color: #2c3e50;
        }
        
        /* Action Bar */
        .action-bar {
            max-width: 1400px;
            margin: 0 auto 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn {
            padding: 8px 20px;
            border-radius: 5px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 12px;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-back {
            background: #fff;
            border: 1px solid var(--border);
            color: #2f3640;
        }
        
        .btn-back:hover {
            background: #f8f9fa;
        }
        
        .btn-print {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 3px 8px rgba(26, 35, 126, 0.2);
        }
        
        .btn-print:hover {
            background: var(--secondary);
        }
        
        /* Main Container */
        .report-wrapper {
            background: #fff;
            max-width: 1400px;
            margin: 0 auto;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border: 1px solid var($border);
            position: relative;
            overflow: hidden;
        }
        
        /* Header */
        .header-main {
            padding: 20px;
            border-bottom: 2px solid var(--primary);
            background: linear-gradient(to right, #f8f9fa, #fff);
        }
        
        .header-main h1 {
            color: var(--primary);
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .header-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10px;
            color: #666;
            margin-top: 10px;
        }
        
        .ref-badge {
            background: var(--light-blue);
            padding: 5px 12px;
            border-radius: 4px;
            font-weight: 600;
            color: var(--primary);
            font-family: 'Courier New', monospace;
        }
        
        /* Stats Bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid var(--border);
        }
        
        .stat-card {
            background: white;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid var(--border);
            text-align: center;
        }
        
        .stat-label {
            font-size: 9px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        
        .stat-value {
            font-size: 16px;
            font-weight: 700;
            color: var(--primary);
        }
        
        /* Table Styling */
        .table-container {
            padding: 20px;
        }
        
        .linkage-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 9px;
        }
        
        .linkage-table th {
            background: var(--header-bg);
            color: var(--primary);
            text-align: center;
            padding: 10px 6px;
            font-weight: 700;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid var(--border);
            position: relative;
        }
        
        .linkage-table th:after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 1px;
            height: 100%;
            background: var(--border);
        }
        
        .linkage-table th:last-child:after {
            display: none;
        }
        
        .linkage-table td {
            padding: 8px 6px;
            border: 1px solid var(--border);
            vertical-align: top;
            font-size: 9px;
            line-height: 1.3;
        }
        
        /* Column widths matching PDF */
        .col-sent-ref { width: 14%; }
        .col-sent-date { width: 8%; }
        .col-title { width: 15%; }
        .col-receiver { width: 8%; }
        .col-dispatch { width: 14%; }
        .col-category { width: 6%; }
        .col-agency { width: 10%; }
        .col-task { width: 12%; }
        .col-task-title { width: 10%; }
        .col-analysed { width: 15%; }
        .col-pending { width: 8%; }
        
        /* Row highlighting */
        .sent-row {
            background: var(--light-blue);
            font-weight: 500;
        }
        
        /* Reference styling */
        .ref {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            font-size: 9px;
            color: #1a237e;
            display: block;
            margin-bottom: 2px;
        }
        
        .date {
            font-size: 8px;
            color: #666;
            display: block;
        }
        
        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-partial {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        /* Agency lists */
        .agency-list {
            font-size: 8px;
            line-height: 1.4;
        }
        
        .agency-item {
            margin-bottom: 3px;
            padding-left: 5px;
            border-left: 2px solid var(--primary);
        }
        
        .pending-highlight {
            color: var(--danger);
            font-weight: 600;
            border-left-color: var(--danger);
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 10px;
            color: #95a5a6;
            font-style: italic;
        }
        
        /* Footer - Removed */
        .footer {
            display: none;
        }
        
        /* Print styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .action-bar {
                display: none;
            }
            
            .report-wrapper {
                box-shadow: none;
                border: none;
                width: 100%;
                max-width: 100%;
                margin: 0;
            }
            
            .stats-bar {
                border: 1px solid #ddd;
            }
            
            .linkage-table th,
            .linkage-table td {
                padding: 6px 4px;
                font-size: 8.5px;
            }
            
            .footer {
                display: none;
            }
        }
        
        /* Responsive */
        @media screen and (max-width: 1200px) {
            .table-container {
                overflow-x: auto;
            }
            
            .linkage-table {
                min-width: 1350px;
            }
        }
    </style>
</head>
<body>

<div class="action-bar">
    <a href="report_out.php" class="btn btn-back">
        <i class="fas fa-arrow-left"></i> Back to List
    </a>
    <button class="btn btn-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print / Export PDF
    </button>
</div>

<div class="report-wrapper">
    <div class="header-main">
        <h1>LETTER LINKAGE REPORT</h1>
        <div class="header-meta">
            <div>
                <span>Generated: <?= date('Y-m-d') ?></span>
            </div>
            <div class="ref-badge">
                <?= htmlspecialchars($sent['letter_ref']) ?>
            </div>
        </div>
    </div>
    
    <div class="stats-bar">
        <div class="stat-card">
            <div class="stat-label">Sent Letter</div>
            <div class="stat-value">1</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Dispatches</div>
            <div class="stat-value"><?= $dispatch_count ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Task Letters</div>
            <div class="stat-value"><?= $task_count ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Agencies</div>
            <div class="stat-value"><?= count($all_agencies) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending</div>
            <div class="stat-value" style="color: var(--danger);"><?= count($pending_agencies) ?></div>
        </div>
    </div>
    
    <div class="table-container">
        <table class="linkage-table">
            <thead>
                <tr>
                    <th class="col-sent-ref">Sent Letter Ref</th>
                    <th class="col-sent-date">Sent Date</th>
                    <th class="col-title">Title</th>
                    <th class="col-receiver">Receiver</th>
                    <th class="col-dispatch">Dispatched Letters (Ref/Date)</th>
                    <th class="col-category">Category</th>
                    <th class="col-agency">Item Agency</th>
                    <th class="col-task">Task Letters (Ref/Date)</th>
                    <th class="col-task-title">Task Letter Title</th>
                    <th class="col-analysed">Analysed Agencies</th>
                    <th class="col-pending">Pending Agencies</th>
                </tr>
            </thead>
            <tbody>
                <?php for($i = 0; $i < $max_rows; $i++): ?>
                <tr class="<?= $i == 0 ? 'sent-row' : '' ?>">
                    <!-- Sent Letter Data (first row only) -->
                    <?php if($i == 0): ?>
                    <td class="col-sent-ref">
                        <span class="ref"><?= htmlspecialchars($sent['letter_ref']) ?></span>
                    </td>
                    <td class="col-sent-date"><?= $sent['letter_date'] ?></td>
                    <td class="col-title"><?= htmlspecialchars($sent['title']) ?></td>
                    <td class="col-receiver"><?= htmlspecialchars($sent['receiver']) ?></td>
                    <?php else: ?>
                    <td colspan="4"></td>
                    <?php endif; ?>
                    
                    <!-- Dispatch Data -->
                    <td class="col-dispatch">
                        <?php if(isset($dispatches[$i])): ?>
                            <span class="ref"><?= htmlspecialchars($dispatches[$i]['letter_ref']) ?></span>
                            <span class="date"><?= $dispatches[$i]['letter_date'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="col-category">
                        <?php if(isset($dispatches[$i])): ?>
                            <div style="font-weight: 600; color: var(--primary);">
                                <?= htmlspecialchars($dispatches[$i]['letter_category'] ?? 'MSS') ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="col-agency">
                        <?php if(isset($dispatches[$i])): ?>
                            <div style="font-weight: 500;">
                                <?= htmlspecialchars($dispatches[$i]['from_agency'] ?? '') ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    
                    <!-- Task Data -->
                    <td class="col-task">
                        <?php if(isset($tasks[$i])): ?>
                            <span class="ref"><?= htmlspecialchars($tasks[$i]['letter_ref']) ?></span>
                            <span class="date"><?= $tasks[$i]['letter_date'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="col-task-title">
                        <?php if(isset($tasks[$i])): ?>
                            <div style="margin-bottom: 4px;">
                                <?= htmlspecialchars($tasks[$i]['Title'] ?? '') ?>
                            </div>
                            <?php if(!empty($tasks[$i]['status'])): ?>
                                <?php 
                                $status_class = '';
                                $status = $tasks[$i]['status'];
                                if($status == 'Completed') $status_class = 'status-completed';
                                elseif($status == 'Partially Replied') $status_class = 'status-partial';
                                else $status_class = 'status-pending';
                                ?>
                                <span class="status-badge <?= $status_class ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    
                    <!-- Agencies Data (first row only) -->
                    <?php if($i == 0): ?>
                    <td class="col-analysed">
                        <div class="agency-list">
                            <?php if(!empty($final_agencies)): ?>
                                <?php foreach($final_agencies as $agency): ?>
                                    <div class="agency-item">
                                        <?= htmlspecialchars($agency) ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">No agencies assigned</div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="col-pending">
                        <div class="agency-list">
                            <?php if(!empty($formatted_pending)): ?>
                                <?php foreach($formatted_pending as $agency): ?>
                                    <div class="agency-item pending-highlight">
                                        <?= htmlspecialchars($agency) ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="color: var(--success); font-weight: 600; padding: 10px; background: #d4edda; border-radius: 4px;">
                                    ✓ ALL AGENCIES COMPLETED
                                </div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <?php else: ?>
                    <td colspan="2"></td>
                    <?php endif; ?>
                </tr>
                <?php endfor; ?>
                
                <!-- Empty state -->
                <?php if($max_rows == 0): ?>
                <tr class="sent-row">
                    <td class="col-sent-ref">
                        <span class="ref"><?= htmlspecialchars($sent['letter_ref']) ?></span>
                    </td>
                    <td class="col-sent-date"><?= $sent['letter_date'] ?></td>
                    <td class="col-title"><?= htmlspecialchars($sent['title']) ?></td>
                    <td class="col-receiver"><?= htmlspecialchars($sent['receiver']) ?></td>
                    <td colspan="7" style="text-align: center; font-style: italic; color: #999;">
                        No linked dispatches or task letters found in junction tables
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Footer completely removed -->
</div>

<script>
    // Set document title for print
    document.title = "Letter Linkage - <?= htmlspecialchars($sent['letter_ref']) ?>";
</script>

</body>
</html>