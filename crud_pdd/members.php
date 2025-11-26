<?php
require 'config.php';
redirectToLogin();

// Handle member deletion
if (isset($_GET['delete_id'])) {
    $member_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM members WHERE id = $member_id");
    header("Location: members.php");
    exit;
}

// Search functionality
$search = $_GET['search'] ?? '';
$where = '';
if ($search) {
    $where = "WHERE m.firstname LIKE '%$search%' OR m.lastname LIKE '%$search%' OR m.uid LIKE '%$search%'";
}

$members = $conn->query("
    SELECT m.*, ms.payment_amount, ms.months_paid, ms.start_date, ms.end_date, ms.remaining_days, ms.status
    FROM members m
    LEFT JOIN memberships ms ON m.id = ms.member_id
    $where
    ORDER BY m.created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Members List - Gym Admin</title>
    <link rel="stylesheet" href="resources/style.css">
</head>
<body>
    <div class="sidebar">
        <h2>Gym Admin</h2>
        <a href="admin.php">📊 Dashboard</a>
        <a href="firebase_crud.php">➕ Register Member</a>
        <a href="members.php" class="active">📋 Members List</a>
        <a href="occupancy.php">🏋️ Gym Occupancy</a>
        <a href="logout.php" class="logout">🚪 Logout</a>
    </div>

    <div class="content">
        <div class="page-header">
            <h1>Registered Members</h1>
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search by name or UID..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">🔍</button>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>UID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Membership Status</th>
                        <th>Remaining Days</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Payment</th>
                        <th>Duration</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($member = $members->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= $member['uid'] ?></strong></td>
                            <td><?= $member['firstname'] ?> <?= $member['lastname'] ?></td>
                            <td><?= $member['phone'] ?></td>
                            <td>
                                <span class="status-badge <?= $member['status'] === 'active' && $member['remaining_days'] > 0 ? 'status-active' : 'status-expired' ?>">
                                    <?= $member['status'] === 'active' && $member['remaining_days'] > 0 ? 'Active' : 'Expired' ?>
                                </span>
                            </td>
                            <td class="<?= $member['remaining_days'] <= 7 ? 'days-warning' : 'days-safe' ?>">
                                <?= $member['remaining_days'] ?>
                            </td>
                            <td><?= $member['start_date'] ?></td>
                            <td><?= $member['end_date'] ?></td>
                            <td>₱<?= number_format($member['payment_amount']) ?></td>
                            <td><?= $member['months_paid'] ?> month<?= $member['months_paid'] > 1 ? 's' : '' ?></td>
                            <td>
                                <a href="?delete_id=<?= $member['id'] ?>" class="btn btn-danger" 
                                   onclick="return confirm('Delete this member?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <?php if ($members->num_rows === 0): ?>
                <div class="empty-state">
                    <p>No members found. <a href="firebase_crud.php">Register your first member</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>