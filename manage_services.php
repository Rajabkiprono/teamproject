<?php
session_start();

// Check if user is logged in and has admin/staff role
if(!isset($_SESSION['user_id'])) {
    header("Location: simple_login.php");
    exit();
}

// Database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=casms", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'customer';

// Check if user has admin or staff privileges
if(!in_array($user_role, ['admin', 'staff'])) {
    header("Location: user_dashboard.php");
    exit();
}

// Handle service creation
if(isset($_POST['create_service'])) {
    $service_name = trim($_POST['service_name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $duration = intval($_POST['duration']);
    $category = $_POST['category'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    
    if(empty($service_name)) $errors[] = "Service name is required";
    if($price <= 0) $errors[] = "Price must be greater than 0";
    if($duration <= 0) $errors[] = "Duration must be greater than 0";
    
    if(empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO services (service_name, description, price, duration, category, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        if($stmt->execute([$service_name, $description, $price, $duration, $category, $is_active])) {
            $_SESSION['success_msg'] = "Service created successfully!";
        } else {
            $_SESSION['error_msg'] = "Error creating service";
        }
    } else {
        $_SESSION['error_msg'] = implode(", ", $errors);
    }
    
    header("Location: manage_services.php");
    exit();
}

// Handle service update
if(isset($_POST['update_service'])) {
    $service_id = $_POST['service_id'];
    $service_name = trim($_POST['service_name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $duration = intval($_POST['duration']);
    $category = $_POST['category'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    
    if(empty($service_name)) $errors[] = "Service name is required";
    if($price <= 0) $errors[] = "Price must be greater than 0";
    if($duration <= 0) $errors[] = "Duration must be greater than 0";
    
    if(empty($errors)) {
        $stmt = $pdo->prepare("UPDATE services SET service_name = ?, description = ?, price = ?, duration = ?, category = ?, is_active = ? WHERE id = ?");
        if($stmt->execute([$service_name, $description, $price, $duration, $category, $is_active, $service_id])) {
            $_SESSION['success_msg'] = "Service updated successfully!";
        } else {
            $_SESSION['error_msg'] = "Error updating service";
        }
    } else {
        $_SESSION['error_msg'] = implode(", ", $errors);
    }
    
    header("Location: manage_services.php");
    exit();
}

// Handle service deletion
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $service_id = $_GET['delete'];
    
    // Check if service has any bookings
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE service_id = ?");
    $stmt->execute([$service_id]);
    $booking_count = $stmt->fetch()['count'];
    
    if($booking_count > 0) {
        $_SESSION['error_msg'] = "Cannot delete service with $booking_count existing bookings. Deactivate it instead.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
        if($stmt->execute([$service_id])) {
            $_SESSION['success_msg'] = "Service deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting service";
        }
    }
    
    header("Location: manage_services.php");
    exit();
}

// Handle toggle status
if(isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $service_id = $_GET['toggle'];
    
    $stmt = $pdo->prepare("SELECT is_active FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $current = $stmt->fetch();
    
    if($current) {
        $new_status = $current['is_active'] ? 0 : 1;
        $stmt = $pdo->prepare("UPDATE services SET is_active = ? WHERE id = ?");
        $stmt->execute([$new_status, $service_id]);
        $_SESSION['success_msg'] = $new_status ? "Service activated!" : "Service deactivated!";
    }
    
    header("Location: manage_services.php");
    exit();
}

// Filter and pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$category_filter = $_GET['category'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if($category_filter !== 'all') {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
}

if($status_filter !== 'all') {
    $is_active = $status_filter === 'active' ? 1 : 0;
    $where_conditions[] = "is_active = ?";
    $params[] = $is_active;
}

if(!empty($search)) {
    $where_conditions[] = "(service_name LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM services $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_services = $stmt->fetch()['total'];
$total_pages = ceil($total_services / $limit);

// Get services
$sql = "SELECT * FROM services $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

// Get statistics
$stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive,
                COUNT(DISTINCT category) as categories,
                AVG(price) as avg_price,
                MIN(price) as min_price,
                MAX(price) as max_price,
                SUM(CASE WHEN category = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN category = 'repair' THEN 1 ELSE 0 END) as repair,
                SUM(CASE WHEN category = 'diagnostic' THEN 1 ELSE 0 END) as diagnostic,
                SUM(CASE WHEN category = 'bodywork' THEN 1 ELSE 0 END) as bodywork,
                SUM(CASE WHEN category = 'electrical' THEN 1 ELSE 0 END) as electrical
              FROM services";
$stats = $pdo->query($stats_sql)->fetch();

// Get categories for filter
$stmt = $pdo->query("SELECT DISTINCT category FROM services ORDER BY category");
$categories = $stmt->fetchAll();

// Get popular services (most booked)
$popular_sql = "SELECT 
                    s.id, s.service_name, COUNT(b.id) as booking_count
                 FROM services s
                 LEFT JOIN bookings b ON s.id = b.service_id
                 GROUP BY s.id
                 ORDER BY booking_count DESC
                 LIMIT 5";
$popular_services = $pdo->query($popular_sql)->fetchAll();

$success_msg = $_SESSION['success_msg'] ?? '';
$error_msg = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services - CASMS Admin</title>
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
            background: #f0f2f8;
            color: #1f2937;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: white;
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            border: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header h1 i {
            color: #2563eb;
            font-size: 32px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -8px rgba(37, 99, 235, 0.4);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .btn-danger {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-success {
            background: #d1fae5;
            color: #059669;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -12px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .stat-header span {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-icon.total { background: #dbeafe; color: #2563eb; }
        .stat-icon.active { background: #d1fae5; color: #059669; }
        .stat-icon.inactive { background: #fee2e2; color: #dc2626; }
        .stat-icon.price { background: #f3e8ff; color: #9333ea; }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 12px;
            color: #64748b;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
            border: 1px solid #e2e8f0;
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 6px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }

        /* Services Grid */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }

        .service-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            transition: all 0.25s ease;
        }

        .service-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px -12px rgba(0,0,0,0.15);
        }

        .service-header {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            padding: 20px;
            color: white;
            position: relative;
        }

        .service-status {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-active {
            background: #10b981;
            color: white;
        }

        .status-inactive {
            background: #ef4444;
            color: white;
        }

        .service-category {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 11px;
            margin-top: 8px;
        }

        .service-body {
            padding: 20px;
        }

        .service-name {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .service-description {
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 16px;
        }

        .service-details {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 16px;
        }

        .detail-item {
            text-align: center;
            flex: 1;
        }

        .detail-label {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 4px;
        }

        .detail-value {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
        }

        .service-actions {
            display: flex;
            gap: 10px;
        }

        .service-actions button,
        .service-actions a {
            flex: 1;
            padding: 10px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-edit {
            background: #dbeafe;
            color: #2563eb;
            border: none;
        }

        .btn-toggle {
            background: #fef3c7;
            color: #d97706;
            border: none;
        }

        .btn-delete {
            background: #fee2e2;
            color: #dc2626;
            border: none;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 24px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #94a3b8;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .pagination a {
            background: white;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .pagination a:hover {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }

        .pagination .active {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }

        /* Alert Messages */
        .alert {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s ease;
        }

        .alert-success {
            background: #ecfdf5;
            color: #047857;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border-left: 4px solid #ef4444;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Header -->
    <div class="header">
        <h1>
            <i class="fas fa-wrench"></i>
            Manage Services
        </h1>
        <div>
            <button onclick="openCreateModal()" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Add New Service
            </button>
            <a href="admin_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if($success_msg): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($success_msg); ?>
        </div>
    <?php endif; ?>

    <?php if($error_msg): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error_msg); ?>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <span>Total Services</span>
                <div class="stat-icon total"><i class="fas fa-tools"></i></div>
            </div>
            <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
            <div class="stat-label">Services Offered</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span>Active</span>
                <div class="stat-icon active"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="stat-value"><?php echo number_format($stats['active']); ?></div>
            <div class="stat-label">Currently Active</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span>Categories</span>
                <div class="stat-icon inactive"><i class="fas fa-tags"></i></div>
            </div>
            <div class="stat-value"><?php echo number_format($stats['categories']); ?></div>
            <div class="stat-label">Service Categories</div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span>Avg Price</span>
                <div class="stat-icon price"><i class="fas fa-dollar-sign"></i></div>
            </div>
            <div class="stat-value">Ksh <?php echo number_format($stats['avg_price'], 0); ?></div>
            <div class="stat-label">Range: <?php echo number_format($stats['min_price']); ?> - <?php echo number_format($stats['max_price']); ?></div>
        </div>
    </div>

    <!-- Category Breakdown -->
    <div class="stats-grid" style="margin-bottom: 30px;">
        <div class="stat-card">
            <div class="stat-header">
                <span>Maintenance</span>
                <div class="stat-icon total"><i class="fas fa-oil-can"></i></div>
            </div>
            <div class="stat-value"><?php echo $stats['maintenance']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span>Repair</span>
                <div class="stat-icon active"><i class="fas fa-car-battery"></i></div>
            </div>
            <div class="stat-value"><?php echo $stats['repair']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span>Diagnostic</span>
                <div class="stat-icon inactive"><i class="fas fa-stethoscope"></i></div>
            </div>
            <div class="stat-value"><?php echo $stats['diagnostic']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span>Bodywork</span>
                <div class="stat-icon price"><i class="fas fa-paint-brush"></i></div>
            </div>
            <div class="stat-value"><?php echo $stats['bodywork']; ?></div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" action="" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-search"></i> Search</label>
                <input type="text" name="search" placeholder="Service name, description..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-tag"></i> Category</label>
                <select name="category">
                    <option value="all" <?php echo $category_filter == 'all' ? 'selected' : ''; ?>>All Categories</option>
                    <option value="maintenance" <?php echo $category_filter == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                    <option value="repair" <?php echo $category_filter == 'repair' ? 'selected' : ''; ?>>Repair</option>
                    <option value="diagnostic" <?php echo $category_filter == 'diagnostic' ? 'selected' : ''; ?>>Diagnostic</option>
                    <option value="bodywork" <?php echo $category_filter == 'bodywork' ? 'selected' : ''; ?>>Bodywork</option>
                    <option value="electrical" <?php echo $category_filter == 'electrical' ? 'selected' : ''; ?>>Electrical</option>
                </select>
            </div>
            <div class="filter-group">
                <label><i class="fas fa-circle"></i> Status</label>
                <select name="status">
                    <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="filter-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Apply Filters
                </button>
            </div>
        </form>
    </div>

    <!-- Services Grid -->
    <div class="services-grid">
        <?php if(empty($services)): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 60px; background: white; border-radius: 20px;">
                <i class="fas fa-tools" style="font-size: 48px; color: #cbd5e1; margin-bottom: 16px; display: block;"></i>
                <p style="color: #64748b;">No services found. Click "Add New Service" to get started.</p>
            </div>
        <?php else: ?>
            <?php foreach($services as $service): ?>
                <div class="service-card">
                    <div class="service-header">
                        <span class="service-status status-<?php echo $service['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php echo $service['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                        <i class="fas fa-wrench" style="font-size: 32px;"></i>
                        <div class="service-category">
                            <i class="fas fa-tag"></i> <?php echo ucfirst($service['category']); ?>
                        </div>
                    </div>
                    <div class="service-body">
                        <h3 class="service-name"><?php echo htmlspecialchars($service['service_name']); ?></h3>
                        <p class="service-description">
                            <?php echo !empty($service['description']) ? htmlspecialchars(substr($service['description'], 0, 100)) : 'No description provided.'; ?>
                            <?php echo strlen($service['description'] ?? '') > 100 ? '...' : ''; ?>
                        </p>
                        <div class="service-details">
                            <div class="detail-item">
                                <div class="detail-label">Price</div>
                                <div class="detail-value">Ksh <?php echo number_format($service['price']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Duration</div>
                                <div class="detail-value"><?php echo $service['duration']; ?> min</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Created</div>
                                <div class="detail-value" style="font-size: 12px;"><?php echo date('M d, Y', strtotime($service['created_at'])); ?></div>
                            </div>
                        </div>
                        <div class="service-actions">
                            <button class="btn-edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($service)); ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <a href="?toggle=<?php echo $service['id']; ?>" class="btn-toggle">
                                <i class="fas fa-<?php echo $service['is_active'] ? 'ban' : 'check'; ?>"></i>
                                <?php echo $service['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </a>
                            <?php if($user_role === 'admin'): ?>
                                <a href="?delete=<?php echo $service['id']; ?>" class="btn-delete" onclick="return confirm('Delete this service? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
            <?php endif; ?>
            
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <?php if($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&category=<?php echo urlencode($category_filter); ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Create Service Modal -->
<div id="createModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add New Service</h3>
            <button class="close-modal" onclick="closeCreateModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Service Name *</label>
                <input type="text" name="service_name" required placeholder="e.g., Oil Change, Brake Repair">
            </div>
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" placeholder="Describe the service..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Price (Ksh) *</label>
                    <input type="number" name="price" step="0.01" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Duration (minutes) *</label>
                    <input type="number" name="duration" required placeholder="30">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Category *</label>
                    <select name="category" required>
                        <option value="maintenance">Maintenance</option>
                        <option value="repair">Repair</option>
                        <option value="diagnostic">Diagnostic</option>
                        <option value="bodywork">Bodywork</option>
                        <option value="electrical">Electrical</option>
                    </select>
                </div>
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="is_active" id="is_active" checked>
                    <label for="is_active" style="margin: 0;">Active (visible to customers)</label>
                </div>
            </div>
            <button type="submit" name="create_service" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-save"></i> Create Service
            </button>
        </form>
    </div>
</div>

<!-- Edit Service Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Service</h3>
            <button class="close-modal" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="service_id" id="edit_service_id">
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Service Name *</label>
                <input type="text" name="service_name" id="edit_service_name" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" id="edit_description"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Price (Ksh) *</label>
                    <input type="number" name="price" id="edit_price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Duration (minutes) *</label>
                    <input type="number" name="duration" id="edit_duration" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Category *</label>
                    <select name="category" id="edit_category" required>
                        <option value="maintenance">Maintenance</option>
                        <option value="repair">Repair</option>
                        <option value="diagnostic">Diagnostic</option>
                        <option value="bodywork">Bodywork</option>
                        <option value="electrical">Electrical</option>
                    </select>
                </div>
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="is_active" id="edit_is_active">
                    <label for="edit_is_active" style="margin: 0;">Active (visible to customers)</label>
                </div>
            </div>
            <button type="submit" name="update_service" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-save"></i> Update Service
            </button>
        </form>
    </div>
</div>

<script>
    function openCreateModal() {
        document.getElementById('createModal').classList.add('active');
    }

    function closeCreateModal() {
        document.getElementById('createModal').classList.remove('active');
    }

    function openEditModal(service) {
        document.getElementById('edit_service_id').value = service.id;
        document.getElementById('edit_service_name').value = service.service_name;
        document.getElementById('edit_description').value = service.description || '';
        document.getElementById('edit_price').value = service.price;
        document.getElementById('edit_duration').value = service.duration;
        document.getElementById('edit_category').value = service.category;
        document.getElementById('edit_is_active').checked = service.is_active == 1;
        document.getElementById('editModal').classList.add('active');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.remove('active');
    }

    // Close modals when clicking outside
    window.onclick = function(event) {
        const createModal = document.getElementById('createModal');
        const editModal = document.getElementById('editModal');
        if (event.target === createModal) {
            closeCreateModal();
        }
        if (event.target === editModal) {
            closeEditModal();
        }
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
</script>

</body>
</html>