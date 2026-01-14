<?php
require "config.php";
checkLogin();
$username = $_SESSION['username'] ?? 'User';

// Check if we need to filter by date
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Default to start of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Default to end of current month

// Validate dates
if (!empty($start_date) && !empty($end_date) && $start_date > $end_date) {
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Letter Linkage Analytics Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <style>
        :root { 
            --primary: #1a237e; 
            --primary-light: #534bae;
            --secondary: #0d47a1;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray: #6c757d;
            --border: #dee2e6;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        /* Dashboard Container */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            padding: 25px 30px;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.1"><circle cx="50" cy="50" r="40" fill="white"/></svg>');
            background-size: 50px;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header p {
            font-size: 14px;
            opacity: 0.9;
            position: relative;
        }
        
        /* Navigation */
        .nav-tabs {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid var(--border);
            padding: 0 30px;
        }
        
        .nav-tab {
            padding: 15px 25px;
            background: none;
            border: none;
            font-size: 14px;
            font-weight: 600;
            color: var(--gray);
            cursor: pointer;
            position: relative;
            transition: all 0.3s;
        }
        
        .nav-tab:hover {
            color: var(--primary);
            background: rgba(26, 35, 126, 0.05);
        }
        
        .nav-tab.active {
            color: var(--primary);
            background: white;
        }
        
        .nav-tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary);
        }
        
        /* Controls */
        .controls {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid var(--border);
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .control-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .control-group label {
            font-size: 12px;
            font-weight: 600;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .control-group input {
            padding: 10px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            min-width: 200px;
            transition: all 0.3s;
        }
        
        .control-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 35, 126, 0.1);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 35, 126, 0.2);
        }
        
        .btn-secondary {
            background: var(--secondary);
            color: white;
        }
        
        .btn-light {
            background: var(--light);
            color: var(--dark);
            border: 1px solid var(--border);
        }
        
        /* Content Area */
        .content {
            padding: 30px;
        }
        
        /* Loading State */
        .loading {
            text-align: center;
            padding: 50px;
            color: var(--gray);
        }
        
        .loading i {
            font-size: 40px;
            margin-bottom: 15px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        /* Metric Cards */
        .metric-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border);
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }
        
        .metric-card.sent::before { background: var(--primary); }
        .metric-card.dispatch::before { background: var(--info); }
        .metric-card.task::before { background: var(--warning); }
        .metric-card.completion::before { background: var(--success); }
        .metric-card.pending::before { background: var(--danger); }
        .metric-card.agency::before { background: #6f42c1; }
        
        .metric-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
            color: white;
        }
        
        .metric-card.sent .metric-icon { background: var(--primary); }
        .metric-card.dispatch .metric-icon { background: var(--info); }
        .metric-card.task .metric-icon { background: var(--warning); }
        .metric-card.completion .metric-icon { background: var(--success); }
        .metric-card.pending .metric-icon { background: var(--danger); }
        .metric-card.agency .metric-icon { background: #6f42c1; }
        
        .metric-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
            line-height: 1;
        }
        
        .metric-label {
            font-size: 14px;
            color: var(--gray);
            font-weight: 500;
        }
        
        .metric-trend {
            font-size: 12px;
            color: var(--gray);
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Charts Container */
        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .chart-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .chart-wrapper {
            height: 250px;
            position: relative;
        }
        
        /* Tables */
        .tables-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 20px;
        }
        
        .table-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .table-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .analysis-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        .analysis-table th {
            background: var(--light);
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid var(--border);
            position: sticky;
            top: 0;
        }
        
        .analysis-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .analysis-table tr:hover {
            background: rgba(26, 35, 126, 0.02);
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        
        /* Progress Bar */
        .progress {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            border-radius: 4px;
        }
        
        /* Summary Card */
        .summary-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border);
            margin-top: 30px;
        }
        
        .summary-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .summary-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .summary-item {
            padding: 15px;
            background: var(--light);
            border-radius: 8px;
            border-left: 4px solid var(--primary);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .control-group input {
                min-width: 100%;
            }
            
            .dashboard-grid,
            .charts-container,
            .tables-container {
                grid-template-columns: 1fr;
            }
            
            .nav-tabs {
                overflow-x: auto;
                padding: 0 15px;
            }
            
            .nav-tab {
                padding: 12px 15px;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="header">
        <h1>
            <i class="fas fa-chart-network"></i>
            Letter Linkage Analytics Dashboard
        </h1>
        <p>Comprehensive analysis of document relationships and system performance</p>
    </div>
    
    <div class="nav-tabs">
        <button class="nav-tab active" onclick="showTab('overview')">
            <i class="fas fa-home"></i> Overview
        </button>
        <button class="nav-tab" onclick="showTab('performance')">
            <i class="fas fa-tachometer-alt"></i> Performance
        </button>
        <button class="nav-tab" onclick="showTab('agencies')">
            <i class="fas fa-building"></i> Agencies
        </button>
        <button class="nav-tab" onclick="showTab('trends')">
            <i class="fas fa-chart-line"></i> Trends
        </button>
    </div>
    
    <div class="controls">
        <div class="control-group">
            <label><i class="fas fa-calendar-alt"></i> Start Date</label>
            <input type="date" id="start_date" value="<?= htmlspecialchars($start_date) ?>">
        </div>
        <div class="control-group">
            <label><i class="fas fa-calendar-alt"></i> End Date</label>
            <input type="date" id="end_date" value="<?= htmlspecialchars($end_date) ?>">
        </div>
        <button class="btn btn-primary" onclick="loadAnalytics()">
            <i class="fas fa-sync-alt"></i> Load Analysis
        </button>
        <button class="btn btn-light" onclick="resetDates()">
            <i class="fas fa-redo"></i> Reset
        </button>
        <a href="comprehensive_report.php?start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>" 
           class="btn btn-secondary" style="margin-left: auto;">
            <i class="fas fa-download"></i> Export Full Report
        </a>
    </div>
    
    <div class="content">
        <!-- Loading State -->
        <div id="loading" class="loading">
            <i class="fas fa-circle-notch"></i>
            <h3>Loading Analytics Data...</h3>
            <p>Please wait while we fetch and analyze your data</p>
        </div>
        
        <!-- Overview Tab -->
        <div id="overviewTab" class="tab-content" style="display: none;">
            <div id="overviewContent"></div>
        </div>
        
        <!-- Performance Tab -->
        <div id="performanceTab" class="tab-content" style="display: none;">
            <div id="performanceContent"></div>
        </div>
        
        <!-- Agencies Tab -->
        <div id="agenciesTab" class="tab-content" style="display: none;">
            <div id="agenciesContent"></div>
        </div>
        
        <!-- Trends Tab -->
        <div id="trendsTab" class="tab-content" style="display: none;">
            <div id="trendsContent"></div>
        </div>
    </div>
</div>

<script>
// Global variables
let charts = {};
let currentTab = 'overview';

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    showTab('overview');
    loadAnalytics();
});

// Tab navigation
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.style.display = 'none';
    });
    
    // Remove active class from all tabs
    document.querySelectorAll('.nav-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName + 'Tab').style.display = 'block';
    
    // Add active class to selected tab
    document.querySelector(`.nav-tab[onclick="showTab('${tabName}')"]`).classList.add('active');
    
    currentTab = tabName;
    
    // Load data for this tab if needed
    if (tabName !== 'overview') {
        loadAnalytics(tabName);
    }
}

// Reset dates to default
function resetDates() {
    const today = new Date();
    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
    const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
    
    document.getElementById('start_date').value = formatDate(firstDay);
    document.getElementById('end_date').value = formatDate(lastDay);
    
    loadAnalytics();
}

function formatDate(date) {
    return date.toISOString().split('T')[0];
}

// Load analytics data
function loadAnalytics(specificTab = null) {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    // Validate dates
    if (startDate && endDate && startDate > endDate) {
        alert('Start date cannot be after end date!');
        return;
    }
    
    // Show loading
    document.getElementById('loading').style.display = 'block';
    const tabToLoad = specificTab || currentTab;
    
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.style.display = 'none';
    });
    
    // Destroy existing charts
    Object.values(charts).forEach(chart => {
        if (chart) chart.destroy();
    });
    charts = {};
    
    // Fetch data
    fetch(`analytics_data.php?start_date=${startDate}&end_date=${endDate}&tab=${tabToLoad}`)
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            // Hide loading
            document.getElementById('loading').style.display = 'none';
            
            if (data.error) {
                showError(data.error);
                return;
            }
            
            // Render the appropriate tab
            renderTab(tabToLoad, data);
            
            // Show the tab
            document.getElementById(tabToLoad + 'Tab').style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('loading').style.display = 'none';
            showError('Failed to load analytics data. Please try again.');
        });
}

// Render tab content
function renderTab(tabName, data) {
    const contentDiv = document.getElementById(tabName + 'Content');
    
    switch(tabName) {
        case 'overview':
            renderOverview(contentDiv, data);
            break;
        case 'performance':
            renderPerformance(contentDiv, data);
            break;
        case 'agencies':
            renderAgencies(contentDiv, data);
            break;
        case 'trends':
            renderTrends(contentDiv, data);
            break;
    }
}

// Render Overview Tab
function renderOverview(container, data) {
    const metrics = data.metrics || {};
    const taskStatus = data.task_status || {};
    const topAgencies = data.top_agencies || [];
    const categoryStats = data.category_stats || [];
    
    const totalTasks = taskStatus.Completed + taskStatus['Partially Replied'] + taskStatus.Pending;
    const completionRate = totalTasks > 0 ? Math.round((taskStatus.Completed / totalTasks) * 100) : 0;
    
    container.innerHTML = `
        <div class="dashboard-grid">
            <div class="metric-card sent">
                <div class="metric-icon">
                    <i class="fas fa-paper-plane"></i>
                </div>
                <div class="metric-value">${metrics.total_sent_letters || 0}</div>
                <div class="metric-label">Sent Letters</div>
                <div class="metric-trend">
                    <i class="fas fa-calendar"></i> ${data.date_range || ''}
                </div>
            </div>
            
            <div class="metric-card dispatch">
                <div class="metric-icon">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="metric-value">${metrics.total_dispatches || 0}</div>
                <div class="metric-label">Dispatches</div>
                <div class="metric-trend">
                    Avg ${metrics.avg_dispatches_per_sent || 0} per letter
                </div>
            </div>
            
            <div class="metric-card task">
                <div class="metric-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="metric-value">${metrics.total_tasks || 0}</div>
                <div class="metric-label">Task Letters</div>
                <div class="metric-trend">
                    Avg ${metrics.avg_tasks_per_sent || 0} per letter
                </div>
            </div>
            
            <div class="metric-card completion">
                <div class="metric-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="metric-value">${completionRate}%</div>
                <div class="metric-label">Completion Rate</div>
                <div class="metric-trend">
                    ${taskStatus.Completed || 0} of ${totalTasks} tasks
                </div>
            </div>
            
            <div class="metric-card pending">
                <div class="metric-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="metric-value">${taskStatus.Pending || 0}</div>
                <div class="metric-label">Pending Tasks</div>
                <div class="metric-trend">
                    ${taskStatus['Partially Replied'] || 0} partially replied
                </div>
            </div>
            
            <div class="metric-card agency">
                <div class="metric-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="metric-value">${topAgencies.length || 0}</div>
                <div class="metric-label">Active Agencies</div>
                <div class="metric-trend">
                    ${topAgencies[0] ? topAgencies[0].agency + ' most active' : 'No data'}
                </div>
            </div>
        </div>
        
        <div class="charts-container">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-chart-pie"></i>
                        Task Status Distribution
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-chart-bar"></i>
                        Top Agencies
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="agenciesChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="tables-container">
            <div class="table-card">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-list-ol"></i>
                        Category Distribution
                    </div>
                </div>
                <table class="analysis-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Count</th>
                            <th>Percentage</th>
                            <th>Trend</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${categoryStats.map(item => `
                            <tr>
                                <td><strong>${item.category || 'Unknown'}</strong></td>
                                <td>${item.count || 0}</td>
                                <td>${item.percentage || 0}%</td>
                                <td>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: ${item.percentage || 0}%; background: ${getCategoryColor(item.category)}"></div>
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            
            <div class="table-card">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-tachometer-alt"></i>
                        Performance Summary
                    </div>
                </div>
                <table class="analysis-table">
                    <thead>
                        <tr>
                            <th>Metric</th>
                            <th>Value</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Average Response Time</td>
                            <td>${data.avg_response_time || 'N/A'}</td>
                            <td><span class="badge ${getPerformanceBadge(data.avg_response_days)}">${getPerformanceText(data.avg_response_days)}</span></td>
                        </tr>
                        <tr>
                            <td>System Utilization</td>
                            <td>${data.system_utilization || '0'}%</td>
                            <td><span class="badge badge-info">Active</span></td>
                        </tr>
                        <tr>
                            <td>Linkage Accuracy</td>
                            <td>${data.linkage_accuracy || '0'}%</td>
                            <td><span class="badge badge-success">High</span></td>
                        </tr>
                        <tr>
                            <td>Pending Actions</td>
                            <td>${taskStatus.Pending || 0}</td>
                            <td><span class="badge ${taskStatus.Pending > 10 ? 'badge-danger' : 'badge-warning'}">${taskStatus.Pending > 10 ? 'High' : 'Normal'}</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="summary-card">
            <div class="summary-title">
                <i class="fas fa-lightbulb"></i>
                Key Insights
            </div>
            <div class="summary-content">
                <div class="summary-item">
                    <strong>📊 Performance Summary</strong>
                    <p>The system processed ${metrics.total_sent_letters || 0} sent letters with ${completionRate}% task completion rate. ${taskStatus.Pending || 0} tasks require immediate attention.</p>
                </div>
                <div class="summary-item">
                    <strong>🎯 Focus Areas</strong>
                    <p>${topAgencies[0] ? 'Agency ' + topAgencies[0].agency + ' has the most assignments (' + topAgencies[0].count + ' tasks).' : 'Monitor agency performance.'}</p>
                </div>
                <div class="summary-item">
                    <strong>📈 Recommendations</strong>
                    <p>${taskStatus.Pending > 10 ? 'High pending tasks detected. Consider reassigning or prioritizing tasks.' : 'System performance is within normal parameters.'}</p>
                </div>
            </div>
        </div>
    `;
    
    // Render charts
    renderStatusChart(taskStatus);
    renderAgenciesChart(topAgencies.slice(0, 8));
}

// Render Performance Tab
function renderPerformance(container, data) {
    const deskStats = data.desk_stats || [];
    const responseTimes = data.response_times || {};
    
    container.innerHTML = `
        <div class="dashboard-grid">
            <div class="metric-card">
                <div class="metric-icon" style="background: #6f42c1;">
                    <i class="fas fa-users"></i>
                </div>
                <div class="metric-value">${deskStats.length || 0}</div>
                <div class="metric-label">Active Desks</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-icon" style="background: #20c997;">
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="metric-value">${data.avg_processing_days || 0}</div>
                <div class="metric-label">Avg Processing Days</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-icon" style="background: #fd7e14;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="metric-value">${data.efficiency_rate || 0}%</div>
                <div class="metric-label">System Efficiency</div>
            </div>
        </div>
        
        <div class="charts-container">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-user-tie"></i>
                        Desk Performance
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="deskChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-clock"></i>
                        Response Time Analysis
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="responseTimeChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="table-card">
            <div class="table-header">
                <div class="table-title">
                    <i class="fas fa-trophy"></i>
                    Top Performing Desks
                </div>
            </div>
            <table class="analysis-table">
                <thead>
                    <tr>
                        <th>Desk</th>
                        <th>Sent Letters</th>
                        <th>Completion Rate</th>
                        <th>Avg Processing</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    ${deskStats.map((desk, index) => `
                        <tr>
                            <td>
                                <strong>${desk.desk || 'Unknown'}</strong>
                                ${index < 3 ? '<span class="badge badge-warning">Top Performer</span>' : ''}
                            </td>
                            <td>${desk.count || 0}</td>
                            <td>${desk.completion_rate || 0}%</td>
                            <td>${desk.avg_days || 0} days</td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar" style="width: ${desk.performance_score || 0}%; background: ${getPerformanceColor(desk.performance_score)}"></div>
                                </div>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
    
    // Render charts
    renderDeskChart(deskStats.slice(0, 6));
    renderResponseTimeChart(responseTimes);
}

// Render Agencies Tab
function renderAgencies(container, data) {
    const topAgencies = data.top_agencies || [];
    const agencyPerformance = data.agency_performance || [];
    
    container.innerHTML = `
        <div class="dashboard-grid">
            <div class="metric-card">
                <div class="metric-icon" style="background: #6f42c1;">
                    <i class="fas fa-city"></i>
                </div>
                <div class="metric-value">${topAgencies.length || 0}</div>
                <div class="metric-label">Total Agencies</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-icon" style="background: #20c997;">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="metric-value">${data.avg_agency_completion || 0}%</div>
                <div class="metric-label">Avg Completion</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-icon" style="background: #fd7e14;">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="metric-value">${data.most_active_agency || 'N/A'}</div>
                <div class="metric-label">Most Active</div>
            </div>
        </div>
        
        <div class="table-card">
            <div class="table-header">
                <div class="table-title">
                    <i class="fas fa-star"></i>
                    Agency Performance Ranking
                </div>
            </div>
            <table class="analysis-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Agency</th>
                        <th>Total Tasks</th>
                        <th>Completed</th>
                        <th>Pending</th>
                        <th>Completion Rate</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    ${agencyPerformance.map((agency, index) => `
                        <tr>
                            <td>${index + 1}</td>
                            <td><strong>${agency.agency || 'Unknown'}</strong></td>
                            <td>${agency.total_tasks || 0}</td>
                            <td><span class="badge badge-success">${agency.completed || 0}</span></td>
                            <td><span class="badge badge-danger">${agency.pending || 0}</span></td>
                            <td>${agency.completion_rate || 0}%</td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar" style="width: ${agency.completion_rate || 0}%; background: ${getCompletionColor(agency.completion_rate)}"></div>
                                </div>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
}

// Render Trends Tab
function renderTrends(container, data) {
    const monthlyTrends = data.monthly_trends || [];
    const dailyTrends = data.daily_trends || [];
    
    container.innerHTML = `
        <div class="charts-container">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-chart-line"></i>
                        Monthly Sent Letters Trend
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-calendar-day"></i>
                        Daily Activity (Last 30 Days)
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="dailyTrendChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="table-card">
            <div class="table-header">
                <div class="table-title">
                    <i class="fas fa-chart-area"></i>
                    Trend Analysis
                </div>
            </div>
            <table class="analysis-table">
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Sent Letters</th>
                        <th>Dispatches</th>
                        <th>Tasks</th>
                        <th>Growth Rate</th>
                        <th>Trend</th>
                    </tr>
                </thead>
                <tbody>
                    ${monthlyTrends.map((trend, index) => `
                        <tr>
                            <td><strong>${trend.period || 'Unknown'}</strong></td>
                            <td>${trend.sent_letters || 0}</td>
                            <td>${trend.dispatches || 0}</td>
                            <td>${trend.tasks || 0}</td>
                            <td>${trend.growth_rate || 0}%</td>
                            <td>
                                <span class="badge ${trend.growth_rate > 0 ? 'badge-success' : 'badge-danger'}">
                                    <i class="fas fa-${trend.growth_rate > 0 ? 'arrow-up' : 'arrow-down'}"></i>
                                    ${trend.growth_rate || 0}%
                                </span>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
    
    // Render trend charts
    renderMonthlyTrendChart(monthlyTrends);
    renderDailyTrendChart(dailyTrends);
}

// Chart rendering functions
function renderStatusChart(taskStatus) {
    const ctx = document.getElementById('statusChart').getContext('2d');
    
    charts.statusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Completed', 'Partially Replied', 'Pending'],
            datasets: [{
                data: [taskStatus.Completed || 0, taskStatus['Partially Replied'] || 0, taskStatus.Pending || 0],
                backgroundColor: ['#28a745', '#ffc107', '#dc3545'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function renderAgenciesChart(agencies) {
    const ctx = document.getElementById('agenciesChart').getContext('2d');
    
    charts.agenciesChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: agencies.map(a => a.agency),
            datasets: [{
                label: 'Task Count',
                data: agencies.map(a => a.count),
                backgroundColor: agencies.map((_, i) => getCategoryColor(i)),
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Tasks'
                    }
                }
            }
        }
    });
}

function renderDeskChart(desks) {
    const ctx = document.getElementById('deskChart').getContext('2d');
    
    charts.deskChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: desks.map(d => d.desk),
            datasets: [{
                label: 'Sent Letters',
                data: desks.map(d => d.count),
                backgroundColor: '#1a237e',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

function renderResponseTimeChart(responseTimes) {
    const ctx = document.getElementById('responseTimeChart').getContext('2d');
    const labels = Object.keys(responseTimes).map(key => {
        switch(key) {
            case 'within_week': return 'Within 1 Week';
            case 'within_month': return 'Within 1 Month';
            case 'within_quarter': return 'Within 3 Months';
            case 'over_quarter': return 'Over 3 Months';
            default: return key;
        }
    });
    
    charts.responseTimeChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: Object.values(responseTimes),
                backgroundColor: ['#28a745', '#ffc107', '#fd7e14', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

function renderMonthlyTrendChart(trends) {
    const ctx = document.getElementById('monthlyTrendChart').getContext('2d');
    
    charts.monthlyTrendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: trends.map(t => t.period),
            datasets: [{
                label: 'Sent Letters',
                data: trends.map(t => t.sent_letters),
                borderColor: '#1a237e',
                backgroundColor: 'rgba(26, 35, 126, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

function renderDailyTrendChart(trends) {
    const ctx = document.getElementById('dailyTrendChart').getContext('2d');
    
    charts.dailyTrendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: trends.map(t => t.date),
            datasets: [
                {
                    label: 'Sent Letters',
                    data: trends.map(t => t.sent_letters),
                    borderColor: '#1a237e',
                    backgroundColor: 'rgba(26, 35, 126, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Tasks',
                    data: trends.map(t => t.tasks),
                    borderColor: '#ffc107',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Helper functions
function getCategoryColor(category) {
    const colors = ['#1a237e', '#2196f3', '#4caf50', '#ff9800', '#9c27b0', '#f44336'];
    if (typeof category === 'number') {
        return colors[category % colors.length];
    }
    
    // Hash the category string to get a consistent color
    let hash = 0;
    for (let i = 0; i < category.length; i++) {
        hash = category.charCodeAt(i) + ((hash << 5) - hash);
    }
    return colors[Math.abs(hash) % colors.length];
}

function getPerformanceBadge(days) {
    if (days <= 7) return 'badge-success';
    if (days <= 14) return 'badge-warning';
    return 'badge-danger';
}

function getPerformanceText(days) {
    if (days <= 7) return 'Fast';
    if (days <= 14) return 'Normal';
    return 'Slow';
}

function getPerformanceColor(score) {
    if (score >= 80) return '#28a745';
    if (score >= 60) return '#ffc107';
    return '#dc3545';
}

function getCompletionColor(rate) {
    if (rate >= 80) return '#28a745';
    if (rate >= 50) return '#ffc107';
    return '#dc3545';
}

function showError(message) {
    const contentDiv = document.getElementById(currentTab + 'Content');
    contentDiv.innerHTML = `
        <div class="empty-state">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>Error Loading Data</h3>
            <p>${message}</p>
            <button class="btn btn-primary" onclick="loadAnalytics()" style="margin-top: 20px;">
                <i class="fas fa-redo"></i> Try Again
            </button>
        </div>
    `;
}

// Auto-refresh every 10 minutes
setInterval(() => {
    loadAnalytics(currentTab);
}, 600000);
</script>

</body>
</html>