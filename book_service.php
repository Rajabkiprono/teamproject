<?php
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: simple_login.php");
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=casms", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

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
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY price ASC")->fetchAll();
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
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: auto;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .card-body {
            padding: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            color: #333;
        }
        .form-group label i {
            color: #667eea;
            margin-right: 8px;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 10px 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25);
        }
        .price-display {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0;
        }
        .price-display h3 {
            color: #2e7d32;
            margin: 0;
            font-size: 28px;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
        }
        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .modal-content {
            border-radius: 15px;
        }
        .service-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
        }
        .text-muted {
            font-size: 12px;
        }
        @media (max-width: 768px) {
            .card-body {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-calendar-plus"></i> Book Service Appointment</h3>
                <p class="mb-0">Welcome, <?php echo htmlspecialchars($user_name); ?></p>
            </div>
            <div class="card-body">
                <?php if(empty($vehicles)): ?>
                    <div class="alert alert-warning text-center">
                        <i class="fas fa-car fa-2x mb-2"></i>
                        <h5>No Vehicles Added</h5>
                        <p>Please add a vehicle first</p>
                        <a href="user_dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                    </div>
                <?php else: ?>
                    <form id="bookingForm">
                        <div class="form-group">
                            <label><i class="fas fa-car"></i> Select Vehicle</label>
                            <select class="form-select" id="vehicle_id" required>
                                <option value="">-- Choose Vehicle --</option>
                                <?php foreach($vehicles as $vehicle): ?>
                                <option value="<?php echo $vehicle['id']; ?>">
                                    <?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model'] . ' - ' . $vehicle['license_plate']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-tools"></i> Select Service</label>
                            <select class="form-select" id="service_id" required>
                                <option value="">-- Choose Service --</option>
                                <?php foreach($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" 
                                        data-price="<?php echo $service['price']; ?>"
                                        data-name="<?php echo htmlspecialchars($service['service_name']); ?>">
                                    <?php echo htmlspecialchars($service['service_name']); ?> - Ksh <?php echo number_format($service['price']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="serviceInfo" style="display: none;" class="service-card">
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted">Service</small>
                                    <p class="fw-bold mb-0" id="service_name">-</p>
                                </div>
                                <div class="col-6 text-end">
                                    <small class="text-muted">Duration</small>
                                    <p class="fw-bold mb-0" id="duration">-</p>
                                </div>
                            </div>
                        </div>

                        <div class="price-display" id="priceDisplay">
                            <small>Estimated Cost</small>
                            <h3 id="amount_display">Ksh 0</h3>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Appointment Date & Time</label>
                            <input type="datetime-local" class="form-control" id="appointment_datetime" required>
                            <small class="text-muted">Monday-Friday, 9:00 AM - 5:00 PM</small>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> M-Pesa Phone Number</label>
                            <input type="tel" class="form-control" id="phone" value="<?php echo htmlspecialchars($user_phone); ?>" 
                                   placeholder="0712345678" required>
                            <small class="text-muted">You will receive a payment prompt on this number</small>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-pen"></i> Additional Notes</label>
                            <textarea class="form-control" id="notes" rows="3" placeholder="Any special requests..."></textarea>
                        </div>

                        <button type="submit" class="btn-submit" id="submitBtn">
                            <i class="fas fa-calendar-check"></i> Confirm Booking & Pay
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-credit-card"></i> M-Pesa Payment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <div id="payment_loading">
                        <div class="spinner-border text-success mb-3" role="status" style="width: 50px; height: 50px;">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <h5>Sending Payment Request...</h5>
                        <p class="text-muted">Please check your phone and enter your M-Pesa PIN</p>
                        <div class="alert alert-info mt-3">
                            <small>Amount: <strong id="modal_amount">Ksh 0</strong></small><br>
                            <small>You will receive a prompt on <strong id="modal_phone">-</strong></small>
                        </div>
                    </div>
                    <div id="payment_success" style="display: none;">
                        <i class="fas fa-check-circle text-success" style="font-size: 60px;"></i>
                        <h5 class="mt-3">Payment Initiated!</h5>
                        <p id="success_message"></p>
                        <p class="text-muted">Check your phone and enter PIN to complete payment</p>
                    </div>
                    <div id="payment_error" style="display: none;">
                        <i class="fas fa-times-circle text-danger" style="font-size: 60px;"></i>
                        <h5 class="mt-3">Error</h5>
                        <p id="error_message"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success" id="viewBookingsBtn" style="display: none;" onclick="window.location.href='user_dashboard.php'">View My Bookings</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set min datetime for appointment
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        tomorrow.setHours(9, 0, 0);
        const minDateTime = tomorrow.toISOString().slice(0, 16);
        document.getElementById('appointment_datetime').min = minDateTime;
        document.getElementById('appointment_datetime').value = minDateTime;

        // Show service details when selected
        document.getElementById('service_id').addEventListener('change', function() {
            const select = this;
            const option = select.options[select.selectedIndex];
            const price = option.dataset.price;
            const name = option.dataset.name;
            const serviceInfo = document.getElementById('serviceInfo');
            const amountDisplay = document.getElementById('amount_display');
            
            if(price) {
                document.getElementById('service_name').innerHTML = name;
                document.getElementById('duration').innerHTML = '30-60 mins';
                amountDisplay.innerHTML = 'Ksh ' + parseInt(price).toLocaleString();
                serviceInfo.style.display = 'block';
            } else {
                serviceInfo.style.display = 'none';
                amountDisplay.innerHTML = 'Ksh 0';
            }
        });

        // Format phone number
        document.getElementById('phone').addEventListener('input', function() {
            let phone = this.value.replace(/[^0-9]/g, '');
            if(phone.startsWith('0')) {
                phone = '254' + phone.substring(1);
            }
            this.value = phone;
        });

        // Handle form submission
        document.getElementById('bookingForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const vehicle_id = document.getElementById('vehicle_id').value;
            const service_id = document.getElementById('service_id').value;
            const appointment_datetime = document.getElementById('appointment_datetime').value;
            const phone = document.getElementById('phone').value;
            const notes = document.getElementById('notes').value;
            
            // Validation
            if(!vehicle_id) {
                alert('Please select a vehicle');
                return;
            }
            if(!service_id) {
                alert('Please select a service');
                return;
            }
            if(!appointment_datetime) {
                alert('Please select appointment date and time');
                return;
            }
            if(!phone) {
                alert('Please enter your M-Pesa phone number');
                return;
            }
            
            // Get the selected service price for display
            const serviceSelect = document.getElementById('service_id');
            const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
            const amount = selectedOption.dataset.price;
            
            // Show modal with amount
            document.getElementById('modal_amount').innerText = 'Ksh ' + parseInt(amount).toLocaleString();
            document.getElementById('modal_phone').innerText = phone;
            
            const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
            paymentModal.show();
            
            // Show loading state
            document.getElementById('payment_loading').style.display = 'block';
            document.getElementById('payment_success').style.display = 'none';
            document.getElementById('payment_error').style.display = 'none';
            
            // Disable submit button
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            
            // Prepare form data
            const formData = new FormData();
            formData.append('vehicle_id', vehicle_id);
            formData.append('service_id', service_id);
            formData.append('appointment_datetime', appointment_datetime);
            formData.append('notes', notes);
            formData.append('payment_method', 'mpesa');
            formData.append('phone', phone);
            
            try {
                const response = await fetch('process_booking_payment.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if(result.success) {
                    document.getElementById('payment_loading').style.display = 'none';
                    document.getElementById('payment_success').style.display = 'block';
                    document.getElementById('success_message').innerHTML = `Booking #${result.booking_number}<br>Amount: Ksh ${result.amount}<br><br><strong>Check your phone for the M-Pesa prompt!</strong>`;
                    
                    // Show view bookings button after 3 seconds
                    setTimeout(() => {
                        document.getElementById('viewBookingsBtn').style.display = 'inline-block';
                    }, 3000);
                } else {
                    document.getElementById('payment_loading').style.display = 'none';
                    document.getElementById('payment_error').style.display = 'block';
                    document.getElementById('error_message').innerHTML = result.message || 'Payment initiation failed. Please try again.';
                }
            } catch(error) {
                document.getElementById('payment_loading').style.display = 'none';
                document.getElementById('payment_error').style.display = 'block';
                document.getElementById('error_message').innerHTML = 'Network error: ' + error.message;
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Confirm Booking & Pay';
            }
        });
    </script>
</body>
</html>