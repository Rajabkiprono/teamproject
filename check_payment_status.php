<?php
session_start();
header('Content-Type: application/json');

require_once 'config/database.php';

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit();
}

$checkout_request_id = $_POST['checkout_request_id'] ?? '';

if(empty($checkout_request_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Checkout request ID is required']);
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT mt.status, mt.mpesa_receipt_number, mt.amount, b.booking_number 
        FROM mpesa_transactions mt
        LEFT JOIN bookings b ON mt.booking_id = b.id
        WHERE mt.checkout_request_id = ?
    ");
    $stmt->bind_param("s", $checkout_request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $transaction = $result->fetch_assoc();
    
    if($transaction) {
        echo json_encode([
            'status' => $transaction['status'],
            'receipt_number' => $transaction['mpesa_receipt_number'],
            'amount' => $transaction['amount'],
            'booking_number' => $transaction['booking_number']
        ]);
    } else {
        echo json_encode(['status' => 'Not Found', 'message' => 'Transaction not found']);
    }
} catch(Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>