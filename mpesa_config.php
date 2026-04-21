<?php
// M-Pesa Configuration
$consumerKey = 'V4aLr5ZxuKsCbHz2EHAtuBZA8vCJ83JoQVzmjfXIokTBZmAp';
$consumerSecret = 'hDNgvb9AZwWBu5OZM9OJFJpiI10FRox2djmtkc1MISdyziIK7g8typy8anA7ZcOy';
$BusinessShortCode = '174379';
$Passkey = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';

// UPDATE THIS WITH YOUR NGROK URL
$CallbackURL = 'https://impotency-veal-theorize.ngrok-free.dev/casmsystem/mpesa_callback.php';

// API URLs
$auth_url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
$stk_push_url = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
?>