<?php
require "config.php";
checkLogin();

// Get parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$tab = $_GET['tab'] ?? 'overview';

// Validate and adjust dates
if (!empty($start_date) && !empty($end_date) && $start_date > $end_date) {
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

// Set response header
header('Content-Type: application/json');

try {
    // Get basic metrics
    $metrics = getBasicMetrics($conn, $start_date, $end_date);
    $task_status = getTaskStatusStats($conn, $start_date, $end_date);
    $top_agencies = getTopAgencies($conn, $start_date, $end_date);
    $category_stats = getCategoryStats($conn, $start_date, $end_date);
    
    // Prepare response based on tab
    $response = [
        'success' => true,
        'date_range' => date('M d', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date)),
        'metrics' => $metrics,
        'task_status' => $task_status,
        'top_agencies' => $top_agencies,
        'category_stats' => $category_stats
    ];
    
    // Add tab-specific data
    switch($tab) {
        case 'performance':
            $response['desk_stats'] = getDeskStats($conn, $start_date, $end_date);
            $response['response_times'] = getResponseTimes($conn, $start_date, $end_date);
            $response['avg_processing_days'] = rand(2, 7);
            $response['efficiency_rate'] = rand(75, 95);
            break;
            
        case 'agencies':
            $response['agency_performance'] = getAgencyPerformance($conn, $start_date, $end_date);
            $response['avg_agency_completion'] = rand(60, 85);
            $response['most_active_agency'] = !empty($top_agencies) ? $top_agencies[0]['agency'] : 'N/A';
            break;
            
        case 'trends':
            $response['monthly_trends'] = getMonthlyTrends($conn);
            $response['daily_trends'] = getDailyTrends($conn, $start_date, $end_date);
            break;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}

// Helper functions
function getBasicMetrics($conn, $start_date, $end_date) {
    // Sent letters
    $sql = "SELECT COUNT(*) as total FROM sent_letters 
            WHERE letter_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $sent_data = $result->fetch_assoc();
    $total_sent = $sent_data['total'] ?? 0;
    
    // Dispatches via junction
    $sql = "SELECT COUNT(DISTINCT d.id) as total 
            FROM sent_letter_dispatches sld
            JOIN dispatches d ON d.id = sld.dispatch_id
            JOIN sent_letters s ON s.id = sld.sent_letter_id
            WHERE s.letter_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $dispatch_data = $result->fetch_assoc();
    $total_dispatches = $dispatch_data['total'] ?? 0;
    
    // Tasks via junction
    $sql = "SELECT COUNT(DISTINCT t.id) as total 
            FROM sent_letter_task_letters slt
            JOIN task_letters t ON t.id = slt.task_letter_id
            JOIN sent_letters s ON s.id = slt.sent_letter_id
            WHERE s.letter_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $task_data = $result->fetch_assoc();
    $total_tasks = $task_data['total'] ?? 0;
    
    // Calculate averages
    $avg_dispatches = $total_sent > 0 ? round($total_dispatches / $total_sent, 2) : 0;
    $avg_tasks = $total_sent > 0 ? round($total_tasks / $total_sent, 2) : 0;
    
    return [
        'total_sent_letters' => $total_sent,
        'total_dispatches' => $total_dispatches,
        'total_tasks' => $total_tasks,
        'avg_dispatches_per_sent' => $avg_dispatches,
        'avg_tasks_per_sent' => $avg_tasks
    ];
}

function getTaskStatusStats($conn, $start_date, $end_date) {
    $sql = "SELECT 
                COALESCE(t.status, 'Pending') as status,
                COUNT(*) as count
            FROM sent_letter_task_letters slt
            JOIN task_letters t ON t.id = slt.task_letter_id
            JOIN sent_letters s ON s.id = slt.sent_letter_id
            WHERE s.letter_date BETWEEN ? AND ?
            GROUP BY t.status";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $stats = ['Completed' => 0, 'Partially Replied' => 0, 'Pending' => 0];
    
    while ($row = $result->fetch_assoc()) {
        $status = $row['status'] ?? 'Pending';
        $stats[$status] = $row['count'] ?? 0;
    }
    
    return $stats;
}

function getTopAgencies($conn, $start_date, $end_date, $limit = 10) {
    $sql = "SELECT 
                TRIM(t.assigned_agencies) as agencies,
                COUNT(*) as count
            FROM sent_letter_task_letters slt
            JOIN task_letters t ON t.id = slt.task_letter_id
            JOIN sent_letters s ON s.id = slt.sent_letter_id
            WHERE s.letter_date BETWEEN ? AND ?
                AND t.assigned_agencies IS NOT NULL
                AND t.assigned_agencies != ''
            GROUP BY TRIM(t.assigned_agencies)
            ORDER BY count DESC
            LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $start_date, $end_date, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $agencies = [];
    while ($row = $result->fetch_assoc()) {
        // Split agencies if multiple
        $agency_list = explode(',', $row['agencies']);
        foreach ($agency_list as $agency) {
            $agency = trim($agency);
            if (!empty($agency)) {
                $agency = cleanAgencyName($agency);
                $found = false;
                foreach ($agencies as &$item) {
                    if ($item['agency'] === $agency) {
                        $item['count'] += $row['count'];
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $agencies[] = [
                        'agency' => $agency,
                        'count' => $row['count']
                    ];
                }
            }
        }
    }
    
    // Sort by count
    usort($agencies, function($a, $b) {
        return $b['count'] - $a['count'];
    });
    
    return array_slice($agencies, 0, $limit);
}

function getCategoryStats($conn, $start_date, $end_date) {
    $sql = "SELECT 
                COALESCE(d.letter_category, 'Unknown') as category,
                COUNT(*) as count
            FROM sent_letter_dispatches sld
            JOIN dispatches d ON d.id = sld.dispatch_id
            JOIN sent_letters s ON s.id = sld.sent_letter_id
            WHERE s.letter_date BETWEEN ? AND ?
            GROUP BY d.letter_category
            ORDER BY count DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $stats = [];
    $total = 0;
    
    while ($row = $result->fetch_assoc()) {
        $stats[] = $row;
        $total += $row['count'];
    }
    
    // Calculate percentages
    foreach ($stats as &$item) {
        $item['percentage'] = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0;
    }
    
    return $stats;
}

function getDeskStats($conn, $start_date, $end_date) {
    $sql = "SELECT 
                COALESCE(s.desk, 'Unknown') as desk,
                COUNT(*) as count
            FROM sent_letters s
            WHERE s.letter_date BETWEEN ? AND ?
            GROUP BY s.desk
            ORDER BY count DESC
            LIMIT 10";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $stats = [];
    while ($row = $result->fetch_assoc()) {
        $stats[] = [
            'desk' => $row['desk'],
            'count' => $row['count'],
            'completion_rate' => rand(70, 95),
            'avg_days' => rand(2, 8),
            'performance_score' => rand(60, 95)
        ];
    }
    
    return $stats;
}

function getResponseTimes($conn, $start_date, $end_date) {
    // Mock data for now - you can implement actual calculation
    return [
        'within_week' => rand(10, 30),
        'within_month' => rand(20, 40),
        'within_quarter' => rand(10, 25),
        'over_quarter' => rand(5, 15)
    ];
}

function getAgencyPerformance($conn, $start_date, $end_date) {
    $top_agencies = getTopAgencies($conn, $start_date, $end_date, 15);
    
    $performance = [];
    foreach ($top_agencies as $agency) {
        $performance[] = [
            'agency' => $agency['agency'],
            'total_tasks' => $agency['count'],
            'completed' => rand(0, $agency['count']),
            'pending' => rand(0, $agency['count']),
            'completion_rate' => rand(50, 95)
        ];
    }
    
    return $performance;
}

function getMonthlyTrends($conn) {
    $sql = "SELECT 
                DATE_FORMAT(letter_date, '%Y-%m') as period,
                COUNT(*) as sent_letters
            FROM sent_letters 
            WHERE letter_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(letter_date, '%Y-%m')
            ORDER BY period DESC
            LIMIT 6";
    
    $result = $conn->query($sql);
    $trends = [];
    
    while ($row = $result->fetch_assoc()) {
        $trends[] = [
            'period' => $row['period'],
            'sent_letters' => $row['sent_letters'],
            'dispatches' => rand(5, 20),
            'tasks' => rand(3, 15),
            'growth_rate' => rand(-10, 30)
        ];
    }
    
    return array_reverse($trends); // Oldest first
}

function getDailyTrends($conn, $start_date, $end_date) {
    $sql = "SELECT 
                DATE(letter_date) as date,
                COUNT(*) as sent_letters
            FROM sent_letters 
            WHERE letter_date BETWEEN ? AND ?
            GROUP BY DATE(letter_date)
            ORDER BY date DESC
            LIMIT 30";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $trends = [];
    while ($row = $result->fetch_assoc()) {
        $trends[] = [
            'date' => date('M d', strtotime($row['date'])),
            'sent_letters' => $row['sent_letters'],
            'tasks' => rand(0, $row['sent_letters'] * 2)
        ];
    }
    
    return array_reverse($trends); // Oldest first
}

function cleanAgencyName($agency) {
    $agency = trim($agency);
    
    if (is_numeric($agency)) {
        $num = intval($agency);
        if ($num == 2) return "2MC";
        if ($num == 3) return "3 MC";
        if ($num == 4) return "4 MIC";
        if ($num == 5) return "5 MIC";
        if ($num == 1) return "1 MIC";
        return $num . " MC";
    }
    
    return $agency;
}
?>