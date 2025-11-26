<?php
require 'config.php';
redirectToLogin();

// Get stats
$total_members = $conn->query("SELECT COUNT(*) as count FROM members")->fetch_assoc()['count'];
$active_members = $conn->query("SELECT COUNT(*) as count FROM memberships WHERE status = 'active' AND remaining_days > 0")->fetch_assoc()['count'];
$current_occupancy = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE checkout_time IS NULL")->fetch_assoc()['count'];
$today_visitors = $conn->query("SELECT COUNT(DISTINCT member_id) as count FROM attendance WHERE DATE(date) = CURDATE()")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gym Admin Dashboard</title>
    <link rel="stylesheet" href="resources/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>💪 GymFlex</h2>
        </div>
        <div class="sidebar-nav">
            <a href="admin.php" class="active">
                <i class="fas fa-chart-bar"></i> Dashboard
            </a>
            <a href="firebase_crud.php">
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

    <!-- Content -->
    <div class="content">
        <div class="page-header">
            <h1>Dashboard Overview</h1>
            <div class="user-welcome">
                <i class="fas fa-user"></i> Welcome, <?= $_SESSION['username'] ?>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Members</h3>
                <span class="stat-number"><?= $total_members ?></span>
            </div>
            <div class="stat-card">
                <h3>Active Members</h3>
                <span class="stat-number"><?= $active_members ?></span>
            </div>
            <div class="stat-card">
                <h3>Currently in Gym</h3>
                <span class="stat-number"><?= $current_occupancy ?></span>
            </div>
            <div class="stat-card">
                <h3>Today's Visitors</h3>
                <span class="stat-number"><?= $today_visitors ?></span>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <div class="action-buttons">
                <a href="firebase_crud.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add New Member
                </a>
                <a href="members.php" class="btn btn-secondary">
                    <i class="fas fa-users"></i> View All Members
                </a>
                <a href="occupancy.php" class="btn btn-warning">
                    <i class="fas fa-dumbbell"></i> Check Gym Occupancy
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h2>Recent Check-ins</h2>
            <?php
            $recent_activity = $conn->query("
                SELECT m.firstname, m.lastname, a.checkin_time 
                FROM attendance a 
                JOIN members m ON a.member_id = m.id 
                WHERE a.date = CURDATE() 
                ORDER BY a.checkin_time DESC 
                LIMIT 10
            ");
            
            if ($recent_activity->num_rows > 0): ?>
                <div class="activity-list">
                    <?php while($activity = $recent_activity->fetch_assoc()): ?>
                        <div class="activity-item">
                            <span class="member-name">
                                <i class="fas fa-user"></i> 
                                <?= $activity['firstname'] ?> <?= $activity['lastname'] ?>
                            </span>
                            <span class="checkin-time">
                                <?= date('H:i', strtotime($activity['checkin_time'])) ?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p><i class="fas fa-info-circle"></i> No activity today.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>