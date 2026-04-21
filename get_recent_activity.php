<?php
session_start();
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=casms", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode([]);
    exit();
}

// Get recent bookings
$stmt = $pdo->query("
    SELECT 
        b.*,
        u.name as user_name,
        v.brand,
        v.model
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN vehicles v ON b.vehicle_id = v.id
    ORDER BY b.created_at DESC
    LIMIT 10
");

$activities = [];
$icons = [
    'pending' => 'fa-clock',
    'completed' => 'fa-check-circle',
    'Completed' => 'fa-check-circle',
    'in_progress' => 'fa-spinner',
    'In Progress' => 'fa-spinner',
    'cancelled' => 'fa-times-circle'
];
$status_text = [
    'pending' => 'Pending',
    'completed' => 'Completed',
    'Completed' => 'Completed',
    'in_progress' => 'In Progress',
    'In Progress' => 'In Progress',
    'cancelled' => 'Cancelled'
];

while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $status = strtolower($row['status'] ?? 'pending');
    $status_key = $row['status'] ?? 'pending';
    
    $activities[] = [
        'icon' => $icons[$status_key] ?? 'fa-calendar',
        'title' => "Booking #{$row['id']} - " . htmlspecialchars($row['user_name'] ?? 'Unknown') . " - " . htmlspecialchars($row['brand'] ?? '') . ' ' . htmlspecialchars($row['model'] ?? ''),
        'time' => date('M d, Y H:i', strtotime($row['created_at'])),
        'status' => str_replace(' ', '-', strtolower($status_text[$status_key] ?? ucfirst($status))),
        'status_text' => $status_text[$status_key] ?? ucfirst($status)
    ];
}

echo json_encode($activities);
?>