<?php
require 'config.php';
redirectToLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $phone = trim($_POST['phone']);
    $payment = floatval($_POST['payment']);
    $months = intval($_POST['months']);
    
    // Generate unique UID
    do {
        $uid = str_pad(mt_rand(1, 99999999), 8, '0', STR_PAD_LEFT);
        $check = $conn->query("SELECT id FROM members WHERE uid = '$uid'");
    } while ($check->num_rows > 0);
    
    // Calculate dates
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+$months months"));
    $remaining_days = ceil((strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24));
    
    $conn->begin_transaction();
    
    try {
        // Insert member
        $stmt = $conn->prepare("INSERT INTO members (uid, firstname, lastname, phone) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $uid, $firstname, $lastname, $phone);
        $stmt->execute();
        $member_id = $conn->insert_id;
        
        // Insert membership
        $stmt = $conn->prepare("INSERT INTO memberships (member_id, payment_amount, months_paid, start_date, end_date, remaining_days) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("idissi", $member_id, $payment, $months, $start_date, $end_date, $remaining_days);
        $stmt->execute();
        
        $conn->commit();
        $success = "Member registered successfully! UID: $uid";
        
        // Clear form
        $_POST = array();
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error registering member: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register Member - Gym Admin</title>
    <link rel="stylesheet" href="resources/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>💪 GymFlex</h2>
        </div>
        <div class="sidebar-nav">
            <a href="admin.php">
                <i class="fas fa-chart-bar"></i> Dashboard
            </a>
            <a href="firebase_crud.php" class="active">
                <i class="fas fa-user-plus"></i> Register Member
            </a>
            <a href="members.php">
                <i class="fas fa-users"></i> Members List
            </a>
            <a href="occupancy.php">
                <i class="fas fa-dumbbell"></i> Gym Occupancy
            </a>
            <a href="logout.php" class="logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="content">
        <div class="page-header">
            <h1>Register New Member</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> First Name</label>
                    <input type="text" name="firstname" value="<?= $_POST['firstname'] ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Last Name</label>
                    <input type="text" name="lastname" value="<?= $_POST['lastname'] ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="text" name="phone" value="<?= $_POST['phone'] ?? '' ?>" required>
                </div>
                
                <div class="payment-section">
                    <h3><i class="fas fa-credit-card"></i> Membership Payment</h3>
                    
                    <div class="form-group">
                        <label>Payment Amount (₱)</label>
                        <input type="number" name="payment" id="paymentInput" min="500" step="500" value="<?= $_POST['payment'] ?? 500 ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Months: <span id="monthsDisplay">1 month</span></label>
                        <input type="range" name="months" id="monthsSlider" min="1" max="12" value="<?= $_POST['months'] ?? 1 ?>" class="slider">
                        <div class="slider-labels">
                            <span>1 month</span>
                            <span>6 months</span>
                            <span>12 months</span>
                        </div>
                    </div>
                    
                    <div class="payment-summary">
                        <p><strong>Monthly Rate:</strong> ₱500</p>
                        <p><strong>Selected Months:</strong> <span id="selectedMonths">1</span></p>
                        <p class="total-amount">Total Amount: ₱<span id="totalAmount">500</span></p>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Register Member
                </button>
            </form>
        </div>
    </div>

    <script>
        // Payment calculator
        const monthsSlider = document.getElementById('monthsSlider');
        const monthsDisplay = document.getElementById('monthsDisplay');
        const selectedMonths = document.getElementById('selectedMonths');
        const totalAmount = document.getElementById('totalAmount');
        const paymentInput = document.getElementById('paymentInput');
        
        function updatePayment() {
            const months = parseInt(monthsSlider.value);
            const total = months * 500;
            
            monthsDisplay.textContent = months + ' month' + (months > 1 ? 's' : '');
            selectedMonths.textContent = months;
            totalAmount.textContent = total.toLocaleString();
            paymentInput.value = total;
        }
        
        monthsSlider.addEventListener('input', updatePayment);
        paymentInput.addEventListener('input', function() {
            const payment = parseInt(this.value) || 0;
            const calculatedMonths = Math.floor(payment / 500);
            const maxMonths = 12;
            
            if (calculatedMonths > 0) {
                const months = Math.min(calculatedMonths, maxMonths);
                monthsSlider.value = months;
                updatePayment();
            }
        });
        
        updatePayment(); // Initial call
    </script>
</body>
</html>