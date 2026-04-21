<?php
require_once 'mpesa_config.php';

function getMpesaAccessToken() {
    global $consumerKey, $consumerSecret, $auth_url;
    
    try {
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
        
        $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        $result = json_decode($curl_response);
        
        if (isset($result->access_token)) {
            return $result->access_token;
        } else {
            throw new Exception("Failed to get token. HTTP Code: $httpcode. Response: " . $curl_response);
        }
    } catch (Exception $e) {
        error_log("M-Pesa Auth Error: " . $e->getMessage());
        return null;
    }
}

function initiateSTKPush($phone, $amount, $accountReference, $transactionDesc, $booking_id) {
    global $BusinessShortCode, $Passkey, $CallbackURL, $stk_push_url;
    
    try {
        $accessToken = getMpesaAccessToken();
        if (!$accessToken) {
            throw new Exception("Could not get access token");
        }
        
        $Timestamp = date('YmdHis');
        $Password = base64_encode($BusinessShortCode . $Passkey . $Timestamp);
        
        // Format phone number (remove 0 or +254, add 254)
        $phone = preg_replace('/^0/', '254', $phone);
        $phone = preg_replace('/^\+/', '', $phone);
        $phone = preg_replace('/^254254/', '254', $phone); // Fix double 254
        
        $curl_post_data = [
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
        ];
        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $stk_push_url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Content-Type:application/json',
            'Authorization:Bearer ' . $accessToken
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($curl_post_data));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($curl);
        $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        $result = json_decode($response);
        
        if ($httpcode == 200 && isset($result->ResponseCode) && $result->ResponseCode == "0") {
            return [
                'success' => true,
                'checkout_request_id' => $result->CheckoutRequestID,
                'message' => 'STK Push initiated successfully'
            ];
        } else {
            return [
                'success' => false,
                'message' => $result->errorMessage ?? $response ?? 'Unknown error'
            ];
        }
    } catch (Exception $e) {
        error_log("STK Push Error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}
?>