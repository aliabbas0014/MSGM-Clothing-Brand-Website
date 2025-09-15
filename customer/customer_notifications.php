<?php
session_start();

// Redirect if customer is not logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/db.php");

$customer_id = $_SESSION['customer_id'];
$notifications = [];
$error_message = '';
$success_message = '';

// --- MODIFIED: Fetch notifications and JOIN with 'orders' table to get OrderStatus ---
$stmt = $conn->prepare("
    SELECT
        nc.id,
        nc.message,
        nc.status,
        nc.created_at,
        nc.order_id,
        o.OrderStatus -- Fetch OrderStatus from the 'orders' table
    FROM
        notifications_customer nc
    LEFT JOIN
        orders o ON nc.order_id = o.order_id -- Join to get order details
    WHERE
        nc.customer_id = ?
    ORDER BY
        nc.created_at DESC
");

if ($stmt) {
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    $stmt->close();
} else {
    $error_message = "Database error fetching notifications: " . $conn->error;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Notifications</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 70px; 
            background-color: #f8f9fa;
        }
        .notification-card {
            background-color: #fff;
            border-radius: .5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 1rem;
            padding: 1.25rem;
            transition: background-color 0.3s ease, border-left 0.3s ease; 
        }
        .notification-card.unread {
            background-color: #e2f3ff; /* Light blue for unread */
            border-left: 5px solid #007bff;
        }
        .notification-card .timestamp {
            font-size: 0.85em;
            color: #6c757d;
        }
        .notification-card .message {
            margin-bottom: .5rem;
        }
        .notification-card .order-link {
            font-size: 0.9em;
            display: flex;
            align-items: center; 
            gap: 5px; 
        }
    </style>
</head>
<body>
    <?php
    include '../includes/header.php';
    ?>

    <div class="container mt-5">
        <h1 class="mb-4">Your Notifications</h1>

        <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $notification): ?>
                <div class="notification-card <?php echo ($notification['status'] == 'unread') ? 'unread' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <p class="message mb-0">
                            <?php if ($notification['status'] == 'unread'): ?>
                                <i class="fas fa-bell text-info me-2"></i>
                            <?php else: ?>
                                <i class="fas fa-bell-slash text-muted me-2"></i>
                            <?php endif; ?>
                            <?php echo nl2br(htmlspecialchars($notification['message'])); ?>
                        </p>
                        <span class="timestamp text-end">
                            <?php echo htmlspecialchars(date('M d, Y H:i', strtotime($notification['created_at']))); ?>
                        </span>
                    </div>
                    <?php if ($notification['order_id']): ?>
                        <p class="order-link mt-2 mb-0">
                            <span>Related to Order:</span>
                            <a href="order_details.php?order_id=<?php echo htmlspecialchars($notification['order_id']); ?>">
                                #<?php echo htmlspecialchars($notification['order_id']); ?> (View Order Details) <i class="fas fa-external-link-alt fa-xs"></i>
                            </a>

                            <?php
                            //Display OrderStatus badge if available ---
                            if (!empty($notification['OrderStatus'])) {
                                $badge_class = 'bg-secondary'; // Default
                                if ($notification['OrderStatus'] == 'Pending') $badge_class = 'bg-warning text-dark'; // Text dark for better contrast on warning
                                else if ($notification['OrderStatus'] == 'Confirmed') $badge_class = 'bg-success'; // Green for confirmed
                                else if ($notification['OrderStatus'] == 'Shipped') $badge_class = 'bg-info';
                                else if ($notification['OrderStatus'] == 'Delivered') $badge_class = 'bg-primary'; // Using primary for delivered, success for confirmed
                                else if ($notification['OrderStatus'] == 'Cancelled') $badge_class = 'bg-danger'; // Red for cancelled

                                echo '<span class="badge ' . $badge_class . ' ms-2">';
                                echo htmlspecialchars($notification['OrderStatus']);
                                echo '</span>';
                            }
                            ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                You have no notifications.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php
    // --- PHASE 2: Mark all notifications as 'read' AFTER they have been displayed ---
    if (!empty($notifications) && isset($conn)) {
        $stmt_mark_read = $conn->prepare("UPDATE notifications_customer SET status = 'read' WHERE customer_id = ? AND status = 'unread'");
        if ($stmt_mark_read) {
            $stmt_mark_read->bind_param("i", $customer_id);
            if (!$stmt_mark_read->execute()) {
                error_log("Error marking customer notifications as read: " . $stmt_mark_read->error);
            }
            $stmt_mark_read->close();
        } else {
            error_log("Database error preparing mark as read statement: " . $conn->error);
        }
    }
    // Close the database connection at the very end of the script
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
    ?>
</body>
</html>