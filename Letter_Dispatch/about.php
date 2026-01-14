<?php
require "config.php";
checkLogin();
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About | Dispatching System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <style>
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        h1 {
            color: #1f3c88;
            margin-bottom: 10px;
        }

        h2 {
            color: #1f3c88;
            margin-top: 30px;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 5px;
        }

        p {
            line-height: 1.7;
            margin-top: 10px;
        }

        ul {
            margin-top: 10px;
            padding-left: 20px;
        }

        ul li {
            margin-bottom: 8px;
        }

        .highlight {
            background: #f0f4ff;
            padding: 15px;
            border-left: 4px solid #1f3c88;
            margin-top: 20px;
            border-radius: 4px;
        }

        .footer-note {
            margin-top: 40px;
            font-size: 0.9em;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container">

    <h1>About the Dispatching System</h1>

    <p>
        The Dispatching System is a centralized digital platform designed to manage, track,
        and monitor official correspondence efficiently. It provides a structured workflow
        for handling <strong>sent letters and dispatch records</strong>, ensuring accuracy,
        transparency, and accountability across organizational units.
    </p>

    <div class="highlight">
        This system replaces manual registers with a secure, searchable, and report-driven
        digital solution tailored for administrative and institutional environments.
    </div>

    <h2>System Objectives</h2>
    <ul>
        <li>To ensure reliable tracking of dispatched and sent letters</li>
        <li>To improve document traceability and reference management</li>
        <li>To minimize delays, duplication, and manual errors</li>
        <li>To provide management-ready reports for decision-making</li>
    </ul>

    <h2>Core Features</h2>
    <ul>
        <li>Recording and management of sent letters and dispatch letters</li>
        <li>Unique reference numbers and date-based tracking</li>
        <li>Desk, unit, and role-based user access</li>
        <li>Advanced filtering by date, desk, unit, and letter type</li>
        <li>Consolidated report views and printable outputs</li>
        <li>Secure login and session-based access control</li>
    </ul>

    <h2>Reporting & Monitoring</h2>
    <p>
        The system provides comprehensive reporting tools that allow users to view,
        analyze, and export dispatch data. Reports include summaries of sent letters,
        dispatch volumes, date-wise activity, and desk-wise performance, all presented
        in a clear tabular format.
    </p>

    <h2>Security & Accountability</h2>
    <p>
        Each action within the system is tied to an authenticated user. This ensures
        accountability, data integrity, and controlled access to sensitive correspondence.
        Role-based permissions further enhance operational security.
    </p>

    <h2>Intended Users</h2>
    <ul>
        <li>Administrative officers</li>
        <li>Dispatch and registry staff</li>
        <li>Unit and desk-level supervisors</li>
        <li>Management and audit personnel</li>
    </ul>

    <h2>Conclusion</h2>
    <p>
        The Dispatching System is built to support structured communication workflows,
        enhance operational efficiency, and maintain a reliable institutional record
        of official correspondence. It is a scalable and professional solution for
        modern administrative environments.
    </p>

    <div class="footer-note">
        Logged in as: <strong><?php echo htmlspecialchars($username); ?></strong>
    </div>

</div>

</body>
</html>
