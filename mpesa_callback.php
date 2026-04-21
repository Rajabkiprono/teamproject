<?php
header("Content-Type: application/json");

// Log the callback
$callback_data = file_get_contents('php://input');
file_put_contents('mpesa_callback_log.txt', date('Y-m-d H:i:s') . " - " . $callback_data . "\n", FILE_APPEND);

$data = json_decode($callback_data);

if (isset($data->Body->stkCallback)) {
    $stkCallback = $data->Body->stkCallback;
    $checkoutRequestID = $stkCallback->CheckoutRequestID;
    $resultCode = $stkCallback->ResultCode;
    $resultDesc = $stkCallback->ResultDesc;
    
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=casms", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if ($resultCode == 0) {
            // Payment successful
            $receipt = "";
            $amount = "";
            
            if (isset($stkCallback->CallbackMetadata->Item)) {
                foreach ($stkCallback->CallbackMetadata->Item as $item) {
                    if ($item->Name == "MpesaReceiptNumber") {
                        $receipt = $item->Value;
                    }
                    if ($item->Name == "Amount") {
                        $amount = $item->Value;
                    }
                }
            }
            
            // Update transaction
            $stmt = $pdo->prepare("UPDATE mpesa_transactions 
                                    SET status = 'Completed', 
                                        mpesa_receipt_number = ?, 
                                        updated_at = NOW() 
                                    WHERE checkout_request_id = ?");
            $stmt->execute([$receipt, $checkoutRequestID]);
            
            // Get booking_id
            $stmt = $pdo->prepare("SELECT booking_id FROM mpesa_transactions WHERE checkout_request_id = ?");
            $stmt->execute([$checkoutRequestID]);
            $transaction = $stmt->fetch();
            
            if ($transaction && $transaction['booking_id']) {
                // Update booking
                $stmt = $pdo->prepare("UPDATE bookings 
                                        SET payment_status = 'paid', 
                                            status = 'confirmed',
                                            updated_at = NOW() 
                                        WHERE id = ?");
                $stmt->execute([$transaction['booking_id']]);
            }
        } else {
            // Payment failed
            $stmt = $pdo->prepare("UPDATE mpesa_transactions 
                                    SET status = 'Failed', 
                                        result_desc = ?,
                                        updated_at = NOW() 
                                    WHERE checkout_request_id = ?");
            $stmt->execute([$resultDesc, $checkoutRequestID]);
        }
        
        echo json_encode(["ResultCode" => 0, "ResultDesc" => "Success"]);
        
    } catch(Exception $e) {
        file_put_contents('mpesa_callback_error.txt', date('Y-m-d H:i:s') . " - " . $e->getMessage() . "\n", FILE_APPEND);
        echo json_encode(["ResultCode" => 1, "ResultDesc" => "Internal Server Error"]);
    }
} else {
    echo json_encode(["ResultCode" => 1, "ResultDesc" => "Invalid callback data"]);
}
?>