<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

include('config/database.php');

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'all';
$mechanic_filter = isset($_GET['mechanic']) ? intval($_GET['mechanic']) : 0;
$date_from = isset($_GET['date_from']) ? mysqli_real_escape_string($conn, $_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? mysqli_real_escape_string($conn, $_GET['date_to']) : '';

// Build query
$query = "SELECT 
    b.*,
    u.name as customer_name,
    u.email as customer_email,
    u.phone as customer_phone,
    v.brand,
    v.model,
    v.license_plate,
    v.color,
    v.year,
    s.service_name,
    s.price,
    s.duration,
    m.name as mechanic_name,
    m.specialization as mechanic_specialization
FROM bookings b
LEFT JOIN users u ON b.user_id = u.id
LEFT JOIN vehicles v ON b.vehicle_id = v.id
LEFT JOIN services s ON b.service_id = s.id
LEFT JOIN users m ON b.mechanic_id = m.id
WHERE b.mechanic_id IS NOT NULL AND b.mechanic_id != '' AND b.mechanic_id != 0";

// Apply filters
if($status_filter != 'all') {
    $query .= " AND b.status = '$status_filter'";
}

if($mechanic_filter > 0) {
    $query .= " AND b.mechanic_id = $mechanic_filter";
}

if($date_from) {
    $query .= " AND DATE(b.created_at) >= '$date_from'";
}

if($date_to) {
    $query .= " AND DATE(b.created_at) <= '$date_to'";
}

$query .= " ORDER BY b.created_at DESC";

$result = mysqli_query($conn, $query);

// Get all mechanics for filter dropdown
$mechanics_query = "SELECT id, name, specialization FROM users WHERE specialization IS NOT NULL AND specialization != '' ORDER BY name";
$mechanics_result = mysqli_query($conn, $mechanics_query);

// Get stats
$stats_query = "SELECT 
    COUNT(*) as total_assigned,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,

    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
    COALESCE(SUM(hours_worked), 0) as total_hours,
    COALESCE(AVG(hours_worked), 0) as avg_hours
FROM bookings 
WHERE mechanic_id IS NOT NULL AND mechanic_id != '' AND mechanic_id != 0";

$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get user info for sidebar
$user_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);
$user_name = $user['name'] ?? 'Admin';
$user_email = $user['email'] ?? 'admin@casms.com';

$page_title = "Assigned Jobs";
$active_page = 'jobs';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - CASMS Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            overflow-x: hidden;
        }

        /* Dashboard Layout */
        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: #ffffff;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.05);
        }

        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: #e2e8f0; }
        .sidebar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        .sidebar-header {
            padding: 28px 24px;
            border-bottom: 1px solid #e2e8f0;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            box-shadow: 0 8px 16px -4px rgba(102,126,234,0.2);
        }

        .logo-text h3 {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.3px;
        }

        .logo-text p {
            font-size: 10px;
            color: #64748b;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }

        .user-card {
            margin: 24px 20px;
            padding: 20px;
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 20px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }

        .user-avatar {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            font-size: 30px;
            font-weight: 700;
            color: white;
            box-shadow: 0 10px 20px -5px rgba(102,126,234,0.3);
        }

        .user-card h4 {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .user-card p {
            font-size: 11px;
            color: #64748b;
        }

        .user-badge {
            display: inline-block;
            background: #ede9fe;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 10px;
            color: #7c3aed;
            font-weight: 600;
            margin-top: 10px;
        }

        .nav-menu {
            padding: 8px 16px;
        }

        .nav-section-title {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
            padding: 12px 18px 8px;
        }

        .nav-item {
            margin-bottom: 4px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 18px;
            color: #475569;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.25s ease;
            font-weight: 500;
            font-size: 14px;
        }

        .nav-link i {
            width: 22px;
            font-size: 18px;
            color: #94a3b8;
            transition: all 0.25s ease;
        }

        .nav-link .nav-badge {
            margin-left: auto;
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 10px;
            color: #64748b;
            font-weight: 600;
        }

        .nav-link:hover {
            background: #f8fafc;
            color: #667eea;
        }

        .nav-link:hover i {
            color: #667eea;
        }

        .nav-item.active .nav-link {
            background: linear-gradient(90deg, #f5f3ff, transparent);
            color: #7c3aed;
            border-left: 3px solid #8b5cf6;
        }

        .nav-item.active .nav-link i {
            color: #8b5cf6;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 28px 36px;
            transition: all 0.3s ease;
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            background: white;
            padding: 16px 28px;
            border-radius: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            border: 1px solid #e2e8f0;
        }

        .page-info h1 {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.3px;
        }

        .page-info p {
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .clock {
            background: #f8fafc;
            padding: 10px 20px;
            border-radius: 40px;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #1e293b;
            border: 1px solid #e2e8f0;
        }

        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 8px 16px 8px 12px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .profile-btn:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }

        .profile-avatar-sm {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 16px;
        }

        .profile-info {
            text-align: left;
        }

        .profile-name {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        .profile-role {
            font-size: 10px;
            color: #64748b;
        }

        .profile-btn i {
            color: #94a3b8;
            font-size: 12px;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 12px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.15);
            border: 1px solid #e2e8f0;
            width: 260px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.25s ease;
            z-index: 100;
        }

        .profile-dropdown.active .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header {
            padding: 16px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .dropdown-avatar {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 20px;
        }

        .dropdown-info h4 {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        .dropdown-info p {
            font-size: 11px;
            color: #64748b;
        }

        .dropdown-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 8px 0;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #475569;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .dropdown-item i {
            width: 20px;
            font-size: 14px;
            color: #94a3b8;
        }

        .dropdown-item:hover {
            background: #f8fafc;
            color: #667eea;
        }

        .dropdown-item.text-danger {
            color: #ef4444;
        }

        .dropdown-item.text-danger:hover {
            background: #fef2f2;
            color: #dc2626;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 24px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.25s ease;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px -12px rgba(0, 0, 0, 0.1);
        }

        .stat-left h3 {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .stat-left p {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            margin-top: 6px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 28px;
            border: 1px solid #e2e8f0;
        }

        .filter-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        .filter-header i {
            font-size: 20px;
            color: #667eea;
        }

        .filter-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
        }

        .filter-form {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 160px;
        }

        .filter-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
        }

        .filter-group select, .filter-group input {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 13px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }

        .filter-group select:focus, .filter-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .btn-filter, .btn-reset {
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
        }

        .btn-filter {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102,126,234,0.4);
        }

        .btn-reset {
            background: #f1f5f9;
            color: #475569;
            text-decoration: none;
        }

        .btn-reset:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        /* Jobs Table Section */
        .jobs-section {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .jobs-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            background: #fafbff;
        }

        .jobs-header h2 {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .jobs-header h2 i {
            color: #667eea;
        }

        .job-count {
            background: #ede9fe;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            color: #7c3aed;
        }

        .export-buttons {
            display: flex;
            gap: 12px;
        }

        .btn-export {
            padding: 8px 18px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: white;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #475569;
        }

        .btn-export:hover {
            background: #f8fafc;
            border-color: #667eea;
            color: #667eea;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 16px 20px;
            background: #f8fafc;
            font-weight: 600;
            font-size: 13px;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
        }

        td {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            color: #334155;
        }

        tr:hover {
            background: #fafbff;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-pending { background: #fef3c7; color: #d97706; }
        .status-in_progress { background: #dbeafe; color: #2563eb; }
        .status-completed { background: #d1fae5; color: #059669; }
        .status-cancelled { background: #fee2e2; color: #dc2626; }

        .vehicle-plate {
            font-weight: 700;
            color: #1e293b;
            font-family: monospace;
            font-size: 12px;
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 6px;
            display: inline-block;
        }

        .vehicle-model {
            font-size: 11px;
            color: #64748b;
            margin-top: 4px;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .btn-view, .btn-update {
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .btn-view {
            background: #eff6ff;
            color: #2563eb;
        }

        .btn-view:hover {
            background: #dbeafe;
            transform: translateX(2px);
        }

        .btn-update {
            background: #ecfdf5;
            color: #059669;
        }

        .btn-update:hover {
            background: #d1fae5;
            transform: translateX(2px);
        }

        .price-tag {
            font-weight: 700;
            color: #059669;
        }

        .duration-badge {
            font-size: 11px;
            color: #64748b;
            display: block;
            margin-top: 4px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 60px;
            margin-bottom: 15px;
            color: #cbd5e1;
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 280px;
                padding: 20px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            .main-content {
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .filter-form {
                flex-direction: column;
            }
            .filter-group {
                width: 100%;
            }
            .jobs-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
<div class="dashboard">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-car-side"></i></div>
                <div class="logo-text">
                    <h3>CASMS</h3>
                    <p>Admin Portal</p>
                </div>
            </div>
        </div>

        <div class="user-card">
            <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <h4><?php echo htmlspecialchars($user_name); ?></h4>
            <p><?php echo htmlspecialchars($user_email); ?></p>
            <div class="user-badge"><i class="fas fa-shield-alt"></i> Administrator</div>
        </div>

        <div class="nav-menu">
            <div class="nav-section-title">MAIN</div>
            <div class="nav-item">
                <a href="admin_dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
            </div>
            <div class="nav-item">
                <a href="manage_services.php" class="nav-link"><i class="fas fa-wrench"></i><span>Services</span></a>
            </div>
            <div class="nav-item active">
                <a href="jobs.php" class="nav-link"><i class="fas fa-tasks"></i><span>Assigned Jobs</span></a>
            </div>
            
           
            
            <div class="nav-section-title">ACCOUNT</div>
            <div class="nav-item">
                <a href="profile.php" class="nav-link"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            </div>
            <div class="nav-item">
                <a href="simple_logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <div class="page-info">
                <h1><i class="fas fa-tasks"></i> Assigned Jobs</h1>
                <p>View and manage all jobs assigned to mechanics</p>
            </div>
            <div class="header-actions">
                <div class="clock"><i class="far fa-clock"></i><span id="realtimeClock">--:--:--</span></div>
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="profile-btn" onclick="toggleDropdown()">
                        <div class="profile-avatar-sm"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                        <div class="profile-info">
                            <div class="profile-name"><?php echo htmlspecialchars($user_name); ?></div>
                            <div class="profile-role">Admin</div>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="dropdown-menu">
                        <div class="dropdown-header">
                            <div class="dropdown-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                            <div class="dropdown-info">
                                <h4><?php echo htmlspecialchars($user_name); ?></h4>
                                <p><?php echo htmlspecialchars($user_email); ?></p>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i><span>My Profile</span></a>
                        <a href="admin_dashboard.php" class="dropdown-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                        <div class="dropdown-divider"></div>
                        <a href="simple_logout.php" class="dropdown-item text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-left">
                    <h3><?php echo number_format($stats['total_assigned'] ?? 0); ?></h3>
                    <p>Total Assigned Jobs</p>
                </div>
                <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-left">
                    <h3><?php echo number_format($stats['pending'] ?? 0); ?></h3>
                    <p>Pending Jobs</p>
                </div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-left">
                    <h3><?php echo number_format($stats['in_progress'] ?? 0); ?></h3>
                    <p>In Progress</p>
                </div>
                <div class="stat-icon"><i class="fas fa-spinner fa-pulse"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-left">
                    <h3><?php echo number_format($stats['completed'] ?? 0); ?></h3>
                    <p>Completed Jobs</p>
                </div>
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-left">
                    <h3><?php echo round($stats['avg_hours'] ?? 0, 1); ?> hrs</h3>
                    <p>Average Hours/Job</p>
                </div>
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-header">
                <i class="fas fa-filter"></i>
                <h3>Filter Jobs</h3>
            </div>
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label><i class="fas fa-tag"></i> Status</label>
                    <select name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-user-cog"></i> Mechanic</label>
                    <select name="mechanic">
                        <option value="0">All Mechanics</option>
                        <?php if($mechanics_result && mysqli_num_rows($mechanics_result) > 0): ?>
                            <?php while($mech = mysqli_fetch_assoc($mechanics_result)): ?>
                                <option value="<?php echo $mech['id']; ?>" <?php echo $mechanic_filter == $mech['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($mech['name']); ?> 
                                    <?php if($mech['specialization']): ?>
                                        (<?php echo htmlspecialchars($mech['specialization']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-search"></i> Apply Filters
                    </button>
                </div>
                <div class="filter-group">
                    <a href="jobs.php" class="btn-reset">
                        <i class="fas fa-undo-alt"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Jobs Table Section -->
        <div class="jobs-section">
            <div class="jobs-header">
                <h2>
                    <i class="fas fa-list-ul"></i> Assigned Jobs List
                    <span class="job-count"><?php echo mysqli_num_rows($result); ?> jobs found</span>
                </h2>
                <div class="export-buttons">
                    <button class="btn-export" onclick="exportToCSV()">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                    <button class="btn-export" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table id="jobsTable">
                    <thead>
                        <tr>
                            <th>Job ID</th>
                            <th>Customer</th>
                            <th>Vehicle</th>
                            <th>Service</th>
                            <th>Mechanic</th>
                            <th>Status</th>
                            <th>Hours</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!$result || mysqli_num_rows($result) == 0): ?>
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>No assigned jobs found matching your criteria</p>
                                        <a href="jobs.php" class="btn-filter" style="display: inline-block; width: auto; padding: 10px 24px;">
                                            <i class="fas fa-sync-alt"></i> Clear Filters
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php while($job = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>
                                        <strong style="color: #667eea;">#<?php echo $job['id']; ?></strong>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($job['customer_name'] ?? 'N/A'); ?></strong>
                                        <br>
                                        <small style="color: #64748b; font-size: 11px;">
                                            <i class="fas fa-phone-alt"></i> <?php echo $job['customer_phone'] ?? 'N/A'; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="vehicle-plate"><?php echo htmlspecialchars($job['license_plate'] ?? 'N/A'); ?></span>
                                        <div class="vehicle-model">
                                            <?php echo htmlspecialchars(($job['brand'] ?? '') . ' ' . ($job['model'] ?? '')); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($job['service_name'] ?? 'N/A'); ?></strong>
                                        <span class="duration-badge">
                                            <i class="far fa-clock"></i> <?php echo $job['duration'] ?? 0; ?> min
                                        </span>
                                        <div class="price-tag">Ksh <?php echo number_format($job['price'] ?? 0, 0); ?></div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($job['mechanic_name'] ?? 'Unassigned'); ?></strong>
                                        <br>
                                        <small style="font-size: 11px; color: #8b5cf6;">
                                            <i class="fas fa-wrench"></i> <?php echo $job['mechanic_specialization'] ?? 'General Mechanic'; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace(' ', '_', $job['status'] ?? 'pending'); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $job['status'] ?? 'Pending')); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $job['hours_worked'] ?? '0'; ?> hrs</strong>
                                        <?php if(($job['hours_worked'] ?? 0) > 0): ?>
                                            <br><small style="font-size: 10px; color: #10b981;">✓ logged</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($job['created_at'] ?? 'now')); ?>
                                        <br>
                                        <small style="font-size: 10px; color: #94a3b8;">
                                            <?php 
                                                $days = floor((time() - strtotime($job['created_at'] ?? 'now')) / 86400);
                                                if($days == 0) echo '<i class="fas fa-fire"></i> Today';
                                                elseif($days == 1) echo 'Yesterday';
                                                else echo $days . ' days ago';
                                            ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="view_job_details.php?id=<?php echo $job['id']; ?>" class="btn-view">
                                                <i class="fas fa-eye"></i> View Details
                                            </a>
                                            <?php if(($job['status'] ?? '') != 'completed' && ($job['status'] ?? '') != 'cancelled'): ?>
                                                <a href="update_job_status.php?id=<?php echo $job['id']; ?>" class="btn-update">
                                                    <i class="fas fa-edit"></i> Update Status
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function updateClock() { 
        const now = new Date(); 
        document.getElementById('realtimeClock').innerHTML = now.toLocaleString('en-US', { weekday:'short', year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:true }); 
    }
    updateClock(); 
    setInterval(updateClock, 1000);

    function toggleDropdown() { 
        document.getElementById('profileDropdown').classList.toggle('active'); 
    }
    
    document.addEventListener('click', function(event) { 
        const dropdown = document.getElementById('profileDropdown'); 
        if (!dropdown.contains(event.target)) dropdown.classList.remove('active');
    });

    function exportToCSV() {
        let table = document.getElementById('jobsTable');
        let rows = table.querySelectorAll('tr');
        let csv = [];
        
        let headers = [];
        table.querySelectorAll('th').forEach(th => {
            headers.push(th.innerText.trim());
        });
        csv.push(headers.join(','));
        
        rows.forEach(row => {
            let rowData = [];
            row.querySelectorAll('td').forEach(cell => {
                let text = cell.innerText.trim().replace(/,/g, ';').replace(/\n/g, ' ');
                rowData.push(text);
            });
            if(rowData.length > 0 && rowData.some(data => data !== '')) {
                csv.push(rowData.join(','));
            }
        });
        
        let blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        let url = URL.createObjectURL(blob);
        let a = document.createElement('a');
        a.href = url;
        a.download = 'assigned_jobs_<?php echo date('Y-m-d'); ?>.csv';
        a.click();
        URL.revokeObjectURL(url);
    }
</script>

</body>
</html>