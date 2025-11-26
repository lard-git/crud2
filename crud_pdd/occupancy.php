<?php
require 'config.php';
redirectToLogin();

// Handle check-in/check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = trim($_POST['uid']);
    
    // Find member
    $member = $conn->query("SELECT m.id FROM members m WHERE m.uid = '$uid'")->fetch_assoc();
    
    if ($member) {
        $member_id = $member['id'];
        
        // Check if member is currently checked in
        $current_checkin = $conn->query("
            SELECT id, checkin_time FROM attendance 
            WHERE member_id = $member_id AND checkout_time IS NULL
        ")->fetch_assoc();
        
        if ($current_checkin) {
            // Check out
            $checkin_time = strtotime($current_checkin['checkin_time']);
            $checkout_time = time();
            $time_spent = round(($checkout_time - $checkin_time) / 60); // minutes
            
            $conn->query("
                UPDATE attendance 
                SET checkout_time = NOW(), time_spent = $time_spent 
                WHERE id = {$current_checkin['id']}
            ");
            $message = "Member checked out successfully. Time spent: {$time_spent} minutes.";
        } else {
            // Check in
            $conn->query("
                INSERT INTO attendance (member_id, checkin_time, date) 
                VALUES ($member_id, NOW(), CURDATE())
            ");
            $message = "Member checked in successfully!";
        }
    } else {
        $error = "Member not found with UID: $uid";
    }
}

// Get current occupancy
$current_occupancy = $conn->query("
    SELECT m.firstname, m.lastname, m.uid, a.checkin_time
    FROM attendance a
    JOIN members m ON a.member_id = m.id
    WHERE a.checkout_time IS NULL
    ORDER BY a.checkin_time DESC
");

// Get today's activity
$today_activity = $conn->query("
    SELECT m.firstname, m.lastname, m.uid, a.checkin_time, a.checkout_time, a.time_spent
    FROM attendance a
    JOIN members m ON a.member_id = m.id
    WHERE a.date = CURDATE()
    ORDER BY a.checkin_time DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gym Occupancy - Gym Admin</title>
    <link rel="stylesheet" href="resources/style.css">
</head>
<body>
    <div class="sidebar">
        <h2>Gym Admin</h2>
        <a href="admin.php">📊 Dashboard</a>
        <a href="firebase_crud.php">➕ Register Member</a>
        <a href="members.php">📋 Members List</a>
        <a href="occupancy.php" class="active">🏋️ Gym Occupancy</a>
        <a href="logout.php" class="logout">🚪 Logout</a>
    </div>

    <div class="content">
        <div class="page-header">
            <h1>Gym Occupancy</h1>
        </div>

        <!-- Check-in Section -->
        <div class="checkin-section">
            <h2>Member Check-in/out</h2>
            <form method="POST" class="checkin-form">
                <input type="text" name="uid" placeholder="Enter Member UID" required autofocus>
                <button type="submit" class="btn btn-primary">Check In/Out</button>
            </form>
            
            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?= $message ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
        </div>

        <!-- Current Occupancy -->
        <div class="occupancy-section">
            <h2>Currently in Gym <span class="badge"><?= $current_occupancy->num_rows ?></span></h2>
            
            <?php if ($current_occupancy->num_rows > 0): ?>
                <div class="members-grid">
                    <?php while($member = $current_occupancy->fetch_assoc()): ?>
                        <div class="member-card">
                            <div class="member-info">
                                <div class="member-name"><?= $member['firstname'] ?> <?= $member['lastname'] ?></div>
                                <div class="member-uid">UID: <?= $member['uid'] ?></div>
                            </div>
                            <div class="checkin-time">
                                <?= date('H:i', strtotime($member['checkin_time'])) ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>No members currently in the gym</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Today's Activity -->
        <div class="activity-section">
            <h2>Today's Activity</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Time Spent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($activity = $today_activity->fetch_assoc()): ?>
                        <tr>
                            <td><?= $activity['firstname'] ?> <?= $activity['lastname'] ?><br><small>UID: <?= $activity['uid'] ?></small></td>
                            <td><?= date('H:i', strtotime($activity['checkin_time'])) ?></td>
                            <td><?= $activity['checkout_time'] ? date('H:i', strtotime($activity['checkout_time'])) : '-' ?></td>
                            <td><?= $activity['time_spent'] ? $activity['time_spent'] . 'm' : '-' ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>