<?php
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: simple_login.php");
    exit();
}

require_once 'config/database.php';

$user_id = $_SESSION['user_id'];

// Get user's vehicles
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$vehicles = $stmt->fetchAll();

// Get user's phone number
$stmt = $pdo->prepare("SELECT phone, name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$user_phone = $user['phone'] ?? '';
$user_name = $user['name'] ?? '';

// Get active services
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Service - CASMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            padding: 30px 15px;
        }
        .booking-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        .card-header h3 {
            margin: 0;
            font-weight: 600;
        }
        .card-body {
            padding: 30px;
        }
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .form-label i {
            color: #667eea;
            margin-right: 8px;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25);
        }
        .service-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            display: none;
        }
        .service-details.active {
            display: block;
        }
        .price-tag {
            font-size: 28px;
            font-weight: bold;
            color: #28a745;
        }
        .payment-methods {
            display: flex;
            gap: 20px;
            margin-top: 15px;
        }
        .payment-method {
            flex: 1;
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .payment-method:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .payment-method.selected {
            border-color: #667eea;
            background: #f0f2ff;
        }
        .payment-method i {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
        }
        .payment-method.mpesa i { color: #6c3; }
        .payment-method.cash i { color: #ff9800; }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            font-size: 16px;
            border-radius: 8px;
            width: 100%;
            margin-top: 20px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        .modal-content {
            border-radius: 15px;
        }
        .alert {
            border-radius: 10px;
        }
        @media (max-width: 768px) {
            .card-body {
                padding: 20px;
            }
            .payment-methods {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-7">
                <div class="booking-card">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-plus"></i> Book Service Appointment</h3>
                        <p class="mb-0 mt-2">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</p>
                    </div>
                    <div class="card-body">
                        <?php if(empty($vehicles)): ?>
                            <div class="alert alert-warning text-center">
                                <i class="fas fa-car fa-2x mb-3 d-block"></i>
                                <h5>No Vehicles Added</h5>
                                <p>You need to add a vehicle before booking a service.</p>
                                <a href="user_dashboard.php?page=vehicles" class="btn btn-primary mt-2">
                                    <i class="fas fa-plus"></i> Add Vehicle
                                </a>
                            </div>
                        <?php else: ?>
                            <form id="bookingForm">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-car"></i> Select Vehicle
                                    </label>
                                    <select name="vehicle_id" id="vehicle_id" class="form-select" required>
                                        <option value="">-- Choose your vehicle --</option>
                                        <?php foreach($vehicles as $vehicle): ?>
                                        <option value="<?php echo $vehicle['id']; ?>">
                                            <?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model'] . ' - ' . $vehicle['license_plate']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-tools"></i> Select Service
                                    </label>
                                    <select name="service_id" id="service_id" class="form-select" required>
                                        <option value="">-- Choose a service --</option>
                                        <?php foreach($services as $service): ?>
                                        <option value="<?php echo $service['id']; ?>" 
                                                data-price="<?php echo $service['price']; ?>"
                                                data-name="<?php echo htmlspecialchars($service['service_name']); ?>">
                                            <?php echo htmlspecialchars($service['service_name']); ?> - Ksh <?php echo number_format($service['price']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div id="serviceDetails" class="service-details">
                                    <h5><i class="fas fa-info-circle"></i> Service Details</h5>
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Service Name</small>
                                            <p class="fw-bold" id="serviceName">-</p>
                                        </div>
                                        <div class="col-6 text-end">
                                            <small class="text-muted">Price</small>
                                            <p class="price-tag" id="servicePrice">Ksh 0</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-calendar-alt"></i> Appointment Date & Time
                                    </label>
                                    <input type="datetime-local" name="appointment_datetime" id="appointment_datetime" 
                                           class="form-control" required>
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle"></i> Available: Monday-Friday, 9:00 AM - 5:00 PM
                                    </small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-phone"></i> M-Pesa Phone Number
                                    </label>
                                    <input type="tel" name="phone" id="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_phone); ?>"
                                           placeholder="0712345678" required>
                                    <small class="text-muted">Enter the M-Pesa registered phone number for payment</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-sticky-note"></i> Additional Notes (Optional)
                                    </label>
                                    <textarea name="notes" id="notes" class="form-control" rows="3" 
                                              placeholder="Any special requests or additional information..."></textarea>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-credit-card"></i> Payment Method
                                    </label>
                                    <div class="payment-methods">
                                        <div class="payment-method mpesa selected" data-method="mpesa">
                                            <i class="fab fa-amazon-pay"></i>
                                            <strong>M-Pesa</strong>
                                            <small class="d-block text-muted">Pay via M-Pesa STK Push</small>
                                        </div>
                                        <div class="payment-method cash" data-method="cash">
                                            <i class="fas fa-money-bill-wave"></i>
                                            <strong>Pay at Garage</strong>
                                            <small class="d-block text-muted">Pay when you arrive</small>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-submit text-white" id="submitBtn">
                                    <i class="fas fa-calendar-check"></i> Confirm Booking & Proceed
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- M-Pesa Payment Modal -->
    <div class="modal fade" id="mpesaModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fab fa-amazon-pay"></i> M-Pesa Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="paymentStatus">
                        <i class="fas fa-spinner fa-spin fa-3x mb-3" style="color: #667eea;"></i>
                        <h5>Processing Payment Request</h5>
                        <p>Please check your phone and enter your M-Pesa PIN to complete the payment.</p>
                        <div class="alert alert-info mt-3">
                            <small>Amount: Ksh <span id="modalAmount">0</span></small><br>
                            <small>Checkout Request ID: <span id="checkoutId">-</span></small>
                        </div>
                    </div>
                    <div id="paymentResult" style="display: none;">
                        <i class="fas fa-check-circle fa-3x mb-3" style="color: #28a745;"></i>
                        <h5 id="resultMessage">Payment Successful!</h5>
                        <p id="resultDetails"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="closeModalBtn">Close</button>
                    <button type="button" class="btn btn-primary" id="checkStatusBtn" style="display: none;">
                        <i class="fas fa-sync-alt"></i> Check Payment Status
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            let currentBookingId = null;
            let currentCheckoutId = null;
            
            // Set min datetime for appointment
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            tomorrow.setHours(9, 0, 0);
            const minDateTime = tomorrow.toISOString().slice(0, 16);
            $('#appointment_datetime').attr('min', minDateTime);
            $('#appointment_datetime').val(minDateTime);
            
            // Show service details on selection
            $('#service_id').change(function() {
                const option = $(this).find(':selected');
                const price = option.data('price');
                const name = option.data('name');
                
                if (price && name) {
                    $('#serviceName').text(name);
                    $('#servicePrice').text('Ksh ' + Number(price).toLocaleString());
                    $('#serviceDetails').addClass('active');
                } else {
                    $('#serviceDetails').removeClass('active');
                }
            });
            
            // Payment method selection
            $('.payment-method').click(function() {
                $('.payment-method').removeClass('selected');
                $(this).addClass('selected');
            });
            
            // Handle form submission
            $('#bookingForm').submit(function(e) {
                e.preventDefault();
                
                const vehicle_id = $('#vehicle_id').val();
                const service_id = $('#service_id').val();
                const appointment_datetime = $('#appointment_datetime').val();
                const phone = $('#phone').val();
                const notes = $('#notes').val();
                const paymentMethod = $('.payment-method.selected').data('method');
                
                if (!vehicle_id || !service_id || !appointment_datetime) {
                    alert('Please fill in all required fields');
                    return;
                }
                
                if (paymentMethod === 'mpesa' && !phone) {
                    alert('Please enter your M-Pesa phone number');
                    return;
                }
                
                // Disable submit button
                const submitBtn = $('#submitBtn');
                submitBtn.prop('disabled', true);
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Processing...');
                
                // Submit booking
                $.ajax({
                    url: 'process_booking.php',
                    method: 'POST',
                    data: {
                        vehicle_id: vehicle_id,
                        service_id: service_id,
                        appointment_datetime: appointment_datetime,
                        notes: notes,
                        payment_method: paymentMethod,
                        phone: phone
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            currentBookingId = response.booking_id;
                            
                            if (paymentMethod === 'mpesa' && response.mpesa_initiated) {
                                currentCheckoutId = response.checkout_request_id;
                                $('#modalAmount').text('Ksh ' + Number(response.amount).toLocaleString());
                                $('#checkoutId').text(response.checkout_request_id);
                                $('#paymentStatus').show();
                                $('#paymentResult').hide();
                                $('#checkStatusBtn').hide();
                                $('#closeModalBtn').text('Close');
                                
                                const mpesaModal = new bootstrap.Modal(document.getElementById('mpesaModal'));
                                mpesaModal.show();
                                
                                // Start checking payment status
                                checkPaymentStatus(currentCheckoutId);
                            } else {
                                // Cash payment - redirect to success page
                                window.location.href = 'user_dashboard.php?msg=' + encodeURIComponent(response.message);
                            }
                        } else {
                            alert('Error: ' + response.message);
                            submitBtn.prop('disabled', false);
                            submitBtn.html('<i class="fas fa-calendar-check"></i> Confirm Booking & Proceed');
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('An error occurred: ' + error);
                        submitBtn.prod('disabled', false);
                        submitBtn.html('<i class="fas fa-calendar-check"></i> Confirm Booking & Proceed');
                    }
                });
            });
            
            let statusCheckInterval;
            
            function checkPaymentStatus(checkoutId) {
                let attempts = 0;
                const maxAttempts = 30; // Check for 1 minute (every 2 seconds)
                
                statusCheckInterval = setInterval(function() {
                    attempts++;
                    
                    $.ajax({
                        url: 'check_payment_status.php',
                        method: 'POST',
                        data: { checkout_request_id: checkoutId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.status === 'Completed') {
                                clearInterval(statusCheckInterval);
                                $('#paymentStatus').hide();
                                $('#paymentResult').show();
                                $('#resultMessage').text('Payment Successful!');
                                $('#resultDetails').html('Transaction ID: ' + response.receipt_number + '<br>Amount: Ksh ' + response.amount);
                                $('#checkStatusBtn').hide();
                                $('#closeModalBtn').text('Continue to Dashboard');
                                $('#closeModalBtn').off('click').on('click', function() {
                                    window.location.href = 'user_dashboard.php?msg=Booking confirmed and payment received!';
                                });
                            } else if (response.status === 'Failed') {
                                clearInterval(statusCheckInterval);
                                $('#paymentStatus').hide();
                                $('#paymentResult').show();
                                $('#resultMessage').text('Payment Failed');
                                $('#resultDetails').html(response.message || 'Payment was not completed. Please try again.');
                                $('#checkStatusBtn').show();
                            } else if (attempts >= maxAttempts) {
                                clearInterval(statusCheckInterval);
                                $('#paymentStatus').hide();
                                $('#paymentResult').show();
                                $('#resultMessage').text('Payment Pending');
                                $('#resultDetails').html('We are still waiting for payment confirmation. You can check status later.');
                                $('#checkStatusBtn').show();
                            }
                        },
                        error: function() {
                            if (attempts >= maxAttempts) {
                                clearInterval(statusCheckInterval);
                            }
                        }
                    });
                }, 2000);
            }
            
            // Manual status check
            $('#checkStatusBtn').click(function() {
                if (currentCheckoutId) {
                    $.ajax({
                        url: 'check_payment_status.php',
                        method: 'POST',
                        data: { checkout_request_id: currentCheckoutId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.status === 'Completed') {
                                $('#resultMessage').text('Payment Successful!');
                                $('#resultDetails').html('Transaction ID: ' + response.receipt_number);
                                $('#checkStatusBtn').hide();
                                setTimeout(function() {
                                    window.location.href = 'user_dashboard.php?msg=Booking confirmed!';
                                }, 2000);
                            } else {
                                alert('Payment status: ' + response.status + '\n' + (response.message || ''));
                            }
                        }
                    });
                }
            });
            
            // Validate phone number
            $('#phone').on('input', function() {
                let phone = $(this).val();
                phone = phone.replace(/[^0-9]/g, '');
                if (phone.startsWith('0')) {
                    phone = '254' + phone.substring(1);
                }
                $(this).val(phone);
            });
        });
    </script>
</body>
</html>