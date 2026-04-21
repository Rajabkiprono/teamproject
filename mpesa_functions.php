<?php
require_once 'mpesa_config.php';

function getMpesaAccessToken() {
    global $consumerKey, $consumerSecret, $auth_url;
    
    $cleanKey = trim($consumerKey);
    $cleanSecret = trim($consumerSecret);
    $credentials = base64_encode($cleanKey . ':' . $cleanSecret);
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $auth_url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array(
        'Authorization: Basic ' . $credentials,
        'Content-Type: application/json'
    ));
    curl_setopt($curl, CURLOPT_HEADER, false);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
    
    $curl_response = curl_exec($curl);
    
    if ($curl_response === false) {
        throw new Exception("CURL Error: " . curl_error($curl));
    }
    
    $result = json_decode($curl_response);
    curl_close($curl);
    
    if (isset($result->access_token)) {
        return $result->access_token;
    } else {
        throw new Exception("Failed to get token: " . print_r($result, true));
    }
}

function initiateSTKPush($phone, $amount, $accountReference, $transactionDesc) {
    global $BusinessShortCode, $Passkey, $CallbackURL, $stk_push_url;
    
    try {
        $accessToken = getMpesaAccessToken();
        $Timestamp = date('YmdHis');
        $Password = base64_encode($BusinessShortCode . $Passkey . $Timestamp);
        
        // Format phone number (remove 0 or +254, ensure it starts with 254)
        $phone = preg_replace('/^0/', '254', $phone);
        $phone = preg_replace('/^\+/', '', $phone);
        $phone = preg_replace('/^254254/', '254', $phone);
        
        $curl_post_data = array(
            'BusinessShortCode' => $BusinessShortCode,
            'Password' => $Password,
            'Timestamp' => $Timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int)$amount,
            'PartyA' => $phone,
            'PartyB' => $BusinessShortCode,
            'PhoneNumber' => $phone,
            'CallBackURL' => $CallbackURL,
            'AccountReference' => $accountReference,
            'TransactionDesc' => $transactionDesc
        );
        
        $data_string = json_encode($curl_post_data);
        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $stk_push_url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        $result = json_decode($response);
        
        // Log the response for debugging
        $log = date('Y-m-d H:i:s') . " - Phone: $phone, Amount: $amount, Response: " . $response . "\n";
        file_put_contents('mpesa_log.txt', $log, FILE_APPEND);
        
        if ($http_code == 200 && isset($result->ResponseCode) && $result->ResponseCode == "0") {
            return array(
                'success' => true,
                'checkout_request_id' => $result->CheckoutRequestID,
                'message' => 'STK Push sent successfully. Check your phone for the M-Pesa prompt.'
            );
        } else {
            $error_msg = isset($result->errorMessage) ? $result->errorMessage : (isset($result->ResponseDescription) ? $result->ResponseDescription : 'Unknown error');
            return array(
                'success' => false,
                'message' => $error_msg,
                'raw_response' => $response
            );
        }
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => $e->getMessage()
        );
    }
}
?>