<?php
require "config.php";
checkLogin();
$username = $_SESSION['username'] ?? 'User';

// Store the report generation time at the beginning
$report_generated_at = date('Y-m-d');

// Check if we need to filter by date
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$export = $_GET['export'] ?? '';

/* 1. FETCH ALL SENT LETTERS WITH OPTIONAL DATE FILTER */
$where_clause = "1=1";
$params = [];
$types = "";

if ($start_date && $end_date) {
    $where_clause = "letter_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    $types = "ss";
} elseif ($start_date) {
    $where_clause = "letter_date >= ?";
    $params[] = $start_date;
    $types = "s";
} elseif ($end_date) {
    $where_clause = "letter_date <= ?";
    $params[] = $end_date;
    $types = "s";
}

$sql = "SELECT * FROM sent_letters WHERE $where_clause ORDER BY letter_date DESC";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$sent_letters_result = $stmt->get_result();
$all_sent_letters = [];
$all_letter_ids = [];

while ($row = $sent_letters_result->fetch_assoc()) {
    $all_sent_letters[$row['id']] = $row;
    $all_letter_ids[] = $row['id'];
}
$stmt->close();

if (empty($all_letter_ids) && $export != 'excel' && $export != 'pdf') {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>No Sent Letters Found</h2></div>");
}

/* 2. FETCH ALL DISPATCHES FOR THESE SENT LETTERS IN ONE QUERY */
$dispatches_by_sent = [];
if (!empty($all_letter_ids)) {
    $ids_str = implode(',', $all_letter_ids);
    $sql = "SELECT sld.sent_letter_id, d.* 
            FROM sent_letter_dispatches sld
            JOIN dispatches d ON d.id = sld.dispatch_id
            WHERE sld.sent_letter_id IN ($ids_str)
            ORDER BY d.letter_date DESC";
    
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $sent_id = $row['sent_letter_id'];
        if (!isset($dispatches_by_sent[$sent_id])) {
            $dispatches_by_sent[$sent_id] = [];
        }
        $dispatches_by_sent[$sent_id][] = $row;
    }
}

/* 3. FETCH ALL TASK LETTERS FOR THESE SENT LETTERS IN ONE QUERY */
$tasks_by_sent = [];
if (!empty($all_letter_ids)) {
    $sql = "SELECT slt.sent_letter_id, t.* 
            FROM sent_letter_task_letters slt
            JOIN task_letters t ON t.id = slt.task_letter_id
            WHERE slt.sent_letter_id IN ($ids_str)
            ORDER BY t.letter_date DESC";
    
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $sent_id = $row['sent_letter_id'];
        if (!isset($tasks_by_sent[$sent_id])) {
            $tasks_by_sent[$sent_id] = [];
        }
        $tasks_by_sent[$sent_id][] = $row;
    }
}

/* 4. FUNCTION TO PROCESS AGENCY DATA */
function processAgencies($conn, $tasks) {
    $all_agencies = [];
    $pending_agencies = [];
    $replied_agencies = [];
    
    foreach($tasks as $task) {
        $task_id = $task['id'];
        
        if (!empty($task['assigned_agencies'])) {
            $agencies = explode(',', $task['assigned_agencies']);
            
            // Check which agencies have replied for this task
            $replied_agencies_for_task = [];
            $reply_query = $conn->prepare("SELECT DISTINCT agency_id FROM task_replies WHERE task_id = ?");
            $reply_query->bind_param("i", $task_id);
            $reply_query->execute();
            $reply_result = $reply_query->get_result();
            while($reply = $reply_result->fetch_assoc()) {
                $replied_agencies_for_task[] = $reply['agency_id'];
            }
            $reply_query->close();
            
            foreach($agencies as $agency_id) {
                $agency_id = trim($agency_id);
                if (!empty($agency_id)) {
                    // Get agency name from database
                    $agency_query = $conn->prepare("SELECT agency_name FROM agency WHERE id = ?");
                    $agency_query->bind_param("i", $agency_id);
                    $agency_query->execute();
                    $agency_query->bind_result($agency_name);
                    
                    if ($agency_query->fetch()) {
                        $formatted_agency = cleanAgencyName($agency_name);
                        $all_agencies[] = $formatted_agency;
                        
                        // Check if this agency has replied
                        if (!in_array($agency_id, $replied_agencies_for_task)) {
                            $pending_agencies[] = $formatted_agency;
                        } else {
                            $replied_agencies[] = $formatted_agency;
                        }
                    }
                    $agency_query->close();
                }
            }
        }
    }
    
    $all_agencies = array_unique($all_agencies);
    sort($all_agencies);
    $pending_agencies = array_unique($pending_agencies);
    $replied_agencies = array_unique($replied_agencies);
    
    // Format agencies
    $formatted_agencies = [];
    foreach($all_agencies as $agency) {
        preg_match('/\d+/', $agency, $matches);
        $number = $matches[0] ?? 0;
        $formatted_agencies[$number] = $agency;
    }
    
    ksort($formatted_agencies);
    
    $final_agencies = [];
    $counter = 1;
    foreach($formatted_agencies as $agency) {
        $final_agencies[] = $counter . '. ' . $agency;
        $counter++;
    }
    
    // Format pending agencies (only those that haven't replied)
    $formatted_pending = [];
    $pending_counter = 1;
    foreach($pending_agencies as $agency) {
        foreach($formatted_agencies as $num => $ag) {
            if ($ag === $agency) {
                $formatted_pending[] = $pending_counter . '. ' . $agency;
                $pending_counter++;
                break;
            }
        }
    }
    
    return [
        'all' => $final_agencies,
        'pending' => $formatted_pending,
        'replied' => $replied_agencies,
        'total_count' => count($all_agencies),
        'pending_count' => count($pending_agencies)
    ];
}

function cleanAgencyName($agency) {
    $agency = trim($agency);
    
    if (is_numeric($agency)) {
        $num = intval($agency);
        if ($num == 2) return "2 MIC";
        if ($num == 3) return "3 (V) MIC";
        if ($num == 4) return "4 MIC";
        if ($num == 5) return "5 MIC";
        if ($num == 1) return "1 MIC";
        if ($num == 6) return "6 (V) MIC";
        if ($num == 7) return "7 MIC";
        if ($num == 8) return "8 MIC";
        if ($num == 9) return "NID";
        if ($num == 10) return "MOD";
        if ($num == 11) return "SIS";
        return $num . " MIC";
    }
    
    return $agency;
}

// Process all sent letters data
$processed_data = [];
foreach ($all_sent_letters as $sent_id => $sent) {
    $tasks = $tasks_by_sent[$sent_id] ?? [];
    $dispatches = $dispatches_by_sent[$sent_id] ?? [];
    
    $agencies_data = processAgencies($conn, $tasks);  // Fixed: Pass $conn as parameter
    
    $max_rows = max(count($dispatches), count($tasks), 1);
    
    $processed_data[$sent_id] = [
        'sent' => $sent,
        'dispatches' => $dispatches,
        'tasks' => $tasks,
        'agencies' => $agencies_data,
        'max_rows' => $max_rows,
        'dispatch_count' => count($dispatches),
        'task_count' => count($tasks)
    ];
}

// Calculate totals for export
$total_sent_letters = count($all_sent_letters);
$total_dispatches = array_sum(array_column($dispatches_by_sent, 'count'));
$total_tasks = array_sum(array_column($tasks_by_sent, 'count'));
$total_agencies = array_sum(array_map(function($item) { return $item['agencies']['total_count']; }, $processed_data));
$total_pending = array_sum(array_map(function($item) { return $item['agencies']['pending_count']; }, $processed_data));

// Handle Excel Export
if ($export == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="letter_linkage_report_' . date('Y-m-d') . '.xls"');
    
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Letter Linkage Report</title></head><body>';
    echo '<table border="1">';
    echo '<tr><th colspan="11" style="background:#1a237e; color:white; font-size:16px; padding:10px;">COMPREHENSIVE LETTER LINKAGE REPORT</th></tr>';
    echo '<tr><td colspan="11">Generated: ' . $report_generated_at . '</td></tr>';
    
    // Summary row
    echo '<tr><td colspan="11" style="background:#f2f2f2; font-weight:bold;">Summary: ' . $total_sent_letters . ' Sent Letters | ' . 
         array_sum(array_map(function($item) { return $item['dispatch_count']; }, $processed_data)) . ' Dispatches | ' .
         array_sum(array_map(function($item) { return $item['task_count']; }, $processed_data)) . ' Task Letters</td></tr>';
    
    // Header row
    echo '<tr style="background:#e8e8e8; font-weight:bold;">';
    echo '<th>Sent Letter Ref</th>';
    echo '<th>Sent Date</th>';
    echo '<th>Title</th>';
    echo '<th>Receiver</th>';
    echo '<th>Dispatch Ref</th>';
    echo '<th>Dispatch Date</th>';
    echo '<th>Category</th>';
    echo '<th>From Agency</th>';
    echo '<th>Task Ref</th>';
    echo '<th>Task Title</th>';
    echo '<th>Status</th>';
    echo '<th>Assigned Agencies</th>';
    echo '<th>Pending Agencies</th>';
    echo '</tr>';
    
    // Data rows
    foreach ($processed_data as $data) {
        $sent = $data['sent'];
        $dispatches = $data['dispatches'];
        $tasks = $data['tasks'];
        $agencies = $data['agencies'];
        
        $max_rows = max(count($dispatches), count($tasks), 1);
        
        for($i = 0; $i < $max_rows; $i++) {
            echo '<tr>';
            
            // Sent Letter Data
            if($i == 0) {
                echo '<td>' . htmlspecialchars($sent['letter_ref']) . '</td>';
                echo '<td>' . $sent['letter_date'] . '</td>';
                echo '<td>' . htmlspecialchars($sent['title']) . '</td>';
                echo '<td>' . htmlspecialchars($sent['receiver']) . '</td>';
            } else {
                echo '<td colspan="4"></td>';
            }
            
            // Dispatch Data
            if(isset($dispatches[$i])) {
                echo '<td>' . htmlspecialchars($dispatches[$i]['letter_ref']) . '</td>';
                echo '<td>' . $dispatches[$i]['letter_date'] . '</td>';
                echo '<td>' . htmlspecialchars($dispatches[$i]['letter_category'] ?? 'MSS') . '</td>';
                echo '<td>' . htmlspecialchars($dispatches[$i]['from_agency'] ?? '') . '</td>';
            } else {
                echo '<td colspan="4"></td>';
            }
            
            // Task Data
            if(isset($tasks[$i])) {
                echo '<td>' . htmlspecialchars($tasks[$i]['letter_ref']) . '</td>';
                echo '<td>' . htmlspecialchars($tasks[$i]['Title'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($tasks[$i]['status'] ?? '') . '</td>';
            } else {
                echo '<td colspan="3"></td>';
            }
            
            // Agencies Data (first row only)
            if($i == 0) {
                echo '<td>' . implode(', ', $agencies['all']) . '</td>';
                echo '<td>' . implode(', ', $agencies['pending']) . '</td>';
            } else {
                echo '<td colspan="2"></td>';
            }
            
            echo '</tr>';
        }
    }
    
    echo '</table>';
    echo '</body></html>';
    exit();
}

// Handle PDF Export (simple HTML to PDF via print)
if ($export == 'pdf') {
    // Just redirect to print version
    echo '<script>window.print();</script>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprehensive Letter Linkage Report</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 0.5cm;
        }
        
        :root { 
            --primary: #1a237e; 
            --secondary: #0d47a1;
            --light-blue: #f2e8ffff;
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
            font-size: 9px;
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
            padding: 8px 15px;
            border-radius: 5px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 11px;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn-back {
            background: #fff;
            border: 1px solid var(--border);
            color: #2f3640;
        }
        
        .btn-print {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 3px 8px rgba(26, 35, 126, 0.2);
        }
        
        .btn-excel {
            background: #2e7d32;
            color: #fff;
            box-shadow: 0 3px 8px rgba(46, 125, 50, 0.2);
        }
        
        .btn-pdf {
            background: #c62828;
            color: #fff;
            box-shadow: 0 3px 8px rgba(198, 40, 40, 0.2);
        }
        
        .btn-group {
            display: flex;
            gap: 8px;
        }
        
        /* Date Filter */
        .filter-bar {
            max-width: 1400px;
            margin: 0 auto 15px;
            background: white;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .filter-bar label {
            font-size: 11px;
            font-weight: 600;
            color: #333;
        }
        
        .filter-bar input {
            padding: 6px 10px;
            border: 1px solid var(--border);
            border-radius: 4px;
            font-size: 11px;
        }
        
        .btn-filter {
            background: #4CAF50;
            color: white;
            padding: 6px 15px;
        }
        
        /* Main Container */
        .report-wrapper {
            background: #fff;
            max-width: 1400px;
            margin: 0 auto;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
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
        
        /* Sent Letter Item */
        .sent-letter-item {
            margin-bottom: 20px;
            border: 1px solid var(--border);
            border-radius: 6px;
            overflow: hidden;
        }
        
        .sent-header {
            background: var(--light-blue);
            padding: 10px 15px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .sent-ref {
            font-family: 'Courier New', monospace;
            font-weight: 700;
            font-size: 12px;
            color: var(--primary);
        }
        
        .sent-meta {
            font-size: 9px;
            color: #000000ff;
        }
        
        /* Table Styling */
        .linkage-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8px;
        }
        
        .linkage-table th {
            background: var(--header-bg);
            color: var(--primary);
            text-align: center;
            padding: 8px 5px;
            font-weight: 700;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid var(--border);
        }
        
        .linkage-table td {
            padding: 6px 5px;
            border: 1px solid var(--border);
            vertical-align: top;
            font-size: 8px;
            line-height: 1.2;
        }
        
        /* Column widths */
        .col-sent-ref { width: 12%; }
        .col-sent-date { width: 7%; }
        .col-title { width: 13%; }
        .col-receiver { width: 7%; }
        .col-dispatch { width: 12%; }
        .col-category { width: 5%; }
        .col-agency { width: 9%; }
        .col-task { width: 10%; }
        .col-task-title { width: 9%; }
        .col-analysed { width: 13%; }
        .col-pending { width: 7%; }
        
        /* Row highlighting */
        .sent-row {
            background: var(--light-blue);
            font-weight: 500;
        }
        
        /* Reference styling */
        .ref {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            font-size: 8px;
            color: #1a237e;
            display: block;
            margin-bottom: 1px;
        }
        
        .date {
            font-size: 7px;
            color: #666;
            display: block;
        }
        
        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 2px;
            font-size: 7px;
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
            font-size: 7px;
            line-height: 1.2;
        }
        
        .agency-item {
            margin-bottom: 2px;
            padding-left: 4px;
        }
        
        .pending-highlight {
            color: var(--danger);
            font-weight: 600;
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 8px;
            color: #95a5a6;
            font-style: italic;
            font-size: 8px;
        }
        
        /* Print styles */
        @media print {
            body {
                background: white;
                padding: 0;
                font-size: 8px;
            }
            
            .action-bar, .filter-bar {
                display: none;
            }
            
            .report-wrapper {
                box-shadow: none;
                border: none;
                width: 100%;
                max-width: 100%;
                margin: 0;
            }
            
            .linkage-table {
                font-size: 7px;
            }
            
            .linkage-table th,
            .linkage-table td {
                padding: 5px 4px;
            }
            
            .sent-letter-item {
                margin-bottom: 10px;
                page-break-inside: avoid;
            }
        }
        
        /* Responsive */
        @media screen and (max-width: 1200px) {
            .table-container {
                overflow-x: auto;
            }
            
            .linkage-table {
                min-width: 1200px;
            }
        }
    </style>
</head>
<body>

<div class="action-bar">
    <a href="home.php" class="btn btn-back">
        <i class="fas fa-arrow-left"></i> Back to List
    </a>
    <div class="btn-group">
        <button class="btn btn-pdf" onclick="exportToPDF()">
            <i class="fas fa-file-pdf"></i> Download PDF
        </button>
        <a href="?export=excel<?= $start_date ? '&start_date=' . urlencode($start_date) : '' ?><?= $end_date ? '&end_date=' . urlencode($end_date) : '' ?>" class="btn btn-excel">
            <i class="fas fa-file-excel"></i> Download Excel
        </a>
        <button class="btn btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>
</div>

<div class="filter-bar">
    <form method="GET" action="" style="display: flex; gap: 10px; align-items: center;">
        <div>
            <label>Start Date:</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
        </div>
        <div>
            <label>End Date:</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
        </div>
        <button type="submit" class="btn btn-filter">
            <i class="fas fa-filter"></i> Filter
        </button>
        <?php if ($start_date || $end_date): ?>
        <a href="?" class="btn" style="background: #6c757d; color: white; padding: 6px 15px;">
            <i class="fas fa-times"></i> Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<div class="report-wrapper">
    <div class="header-main">
        <h1>COMPREHENSIVE LETTER LINKAGE REPORT</h1>
        <div class="header-meta">
            <div>
                <span>Generated: <?= htmlspecialchars($report_generated_at) ?></span>
                <?php if ($start_date || $end_date): ?>
                <span style="margin-left: 15px;">
                    Date Range: 
                    <?= $start_date ? htmlspecialchars($start_date) : 'All' ?> 
                    to 
                    <?= $end_date ? htmlspecialchars($end_date) : 'All' ?>
                </span>
                <?php endif; ?>
            </div>
            <div style="font-weight: 600; color: var(--primary);">
                Showing <?= count($processed_data) ?> Sent Letters
            </div>
        </div>
    </div>
    
    <div style="padding: 20px;">
        <?php if (empty($processed_data)): ?>
            <div style="text-align: center; padding: 50px; color: #95a5a6;">
                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;"></i>
                <h3>No Sent Letters Found</h3>
                <p>Try adjusting your date filters or check if there are any sent letters in the system.</p>
            </div>
        <?php else: ?>
            <?php foreach ($processed_data as $sent_id => $data): 
                $sent = $data['sent'];
                $dispatches = $data['dispatches'];
                $tasks = $data['tasks'];
                $agencies = $data['agencies'];
                $max_rows = $data['max_rows'];
            ?>
            <div class="sent-letter-item">
                <div class="sent-header">
                    <div class="sent-ref"><?= htmlspecialchars($sent['letter_ref']) ?></div>
                    <div class="sent-meta">
                        Date: <?= $sent['letter_date'] ?> | 
                        To: <?= htmlspecialchars($sent['receiver']) ?> | 
                        Title: <?= htmlspecialchars($sent['title']) ?>
                    </div>
                </div>
                
                <div style="padding: 10px;">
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
                                
                                <?php if($i == 0): ?>
                                <td class="col-analysed">
                                    <div class="agency-list">
                                        <?php if(!empty($agencies['all'])): ?>
                                            <?php foreach($agencies['all'] as $agency): ?>
                                                <div class="agency-item"><?= htmlspecialchars($agency) ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="empty-state">No agencies</div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="col-pending">
                                    <div class="agency-list">
                                        <?php if(!empty($agencies['pending'])): ?>
                                            <?php foreach($agencies['pending'] as $agency): ?>
                                                <div class="agency-item pending-highlight"><?= htmlspecialchars($agency) ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div style="color: var(--success); font-weight: 600; font-size: 7px;">
                                                ✓ ALL COMPLETED
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php else: ?>
                                <td colspan="2"></td>
                                <?php endif; ?>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    // Set document title for print with consistent generation time
    document.title = "Comprehensive Letter Linkage Report - Generated: <?= $report_generated_at ?> - <?= count($processed_data) ?> Letters";
    
    // Export to PDF function
    function exportToPDF() {
        window.print();
    }
    
    // Add print optimization
    window.addEventListener('beforeprint', () => {
        // Add page breaks after every 3 sent letters for better print layout
        const sentItems = document.querySelectorAll('.sent-letter-item');
        sentItems.forEach((item, index) => {
            if ((index + 1) % 3 === 0 && index !== sentItems.length - 1) {
                const pageBreak = document.createElement('div');
                pageBreak.style.pageBreakAfter = 'always';
                item.parentNode.insertBefore(pageBreak, item.nextSibling);
            }
        });
    });
    
    // Auto-print if PDF export is requested
    <?php if ($export == 'pdf'): ?>
    window.addEventListener('load', function() {
        window.print();
        // After printing, redirect back without export parameter
        setTimeout(function() {
            window.history.replaceState({}, document.title, window.location.pathname + '?');
        }, 1000);
    });
    <?php endif; ?>
</script>

</body>
</html>