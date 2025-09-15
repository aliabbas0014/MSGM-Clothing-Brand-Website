<?php
// Ensure session is started.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection.
include_once(__DIR__ . '/../../includes/db.php');

$unread_notifications_count = 0;
$unread_order_notifications_count = 0;
$unread_feedback_notifications_count = 0;
$latest_unread_order_id = null;

if (isset($_SESSION['admin_id']) && isset($conn) && is_object($conn) && get_class($conn) == 'mysqli' && $conn->ping()) {
    $admin_id = $_SESSION['admin_id'];

    // 1. Query for ALL unread notifications (for the bell icon)
    $query_unread_all = "SELECT COUNT(*) AS unread_count FROM notifications_admin WHERE admin_id = ? AND is_read = 0";
    $stmt_unread_all = $conn->prepare($query_unread_all);
    if ($stmt_unread_all) {
        $stmt_unread_all->bind_param("i", $admin_id);
        $stmt_unread_all->execute();
        $result_unread_all = $stmt_unread_all->get_result();
        $row_unread_all = $result_unread_all->fetch_assoc();
        $unread_notifications_count = $row_unread_all['unread_count'];
        $stmt_unread_all->close();
    } else {
        error_log("Failed to prepare statement for all unread notifications: " . $conn->error);
    }

    // 2. Query specifically for UNREAD ORDER NOTIFICATIONS COUNT (for the Orders link badge)
    $query_unread_orders_count = "SELECT COUNT(*) AS unread_order_count FROM notifications_admin WHERE admin_id = ? AND is_read = 0 AND message LIKE '%Order ID:%'";
    $stmt_unread_orders_count = $conn->prepare($query_unread_orders_count);
    if ($stmt_unread_orders_count) {
        $stmt_unread_orders_count->bind_param("i", $admin_id);
        $stmt_unread_orders_count->execute();
        $result_unread_orders_count = $stmt_unread_orders_count->get_result();
        $row_unread_orders_count = $result_unread_orders_count->fetch_assoc();
        $unread_order_notifications_count = $row_unread_orders_count['unread_order_count'];
        $stmt_unread_orders_count->close();
    } else {
        error_log("Failed to prepare statement for unread order notifications count: " . $conn->error);
    }

    // 3. If there are unread orders, fetch the message of the LATEST one to get its ID for highlighting
    if ($unread_order_notifications_count > 0) {
        $query_latest_unread_order_msg = "SELECT message FROM notifications_admin WHERE admin_id = ? AND is_read = 0 AND message LIKE '%Order ID:%' ORDER BY created_at DESC, notification_id DESC LIMIT 1";
        $stmt_latest_unread_order_msg = $conn->prepare($query_latest_unread_order_msg);
        if ($stmt_latest_unread_order_msg) {
            $stmt_latest_unread_order_msg->bind_param("i", $admin_id);
            $stmt_latest_unread_order_msg->execute();
            $result_latest_unread_order_msg = $stmt_latest_unread_order_msg->get_result();
            $row_latest_unread_order_msg = $result_latest_unread_order_msg->fetch_assoc();

            // Check if a row was actually returned before trying to access 'message'
            if ($row_latest_unread_order_msg && isset($row_latest_unread_order_msg['message'])) {
                // Extract order ID using regex from the message
                if (preg_match('/Order ID: <b>(\d+)<\/b>/', $row_latest_unread_order_msg['message'], $matches)) {
                    $latest_unread_order_id = $matches[1];
                }
            }
            $stmt_latest_unread_order_msg->close();
        } else {
            error_log("Failed to prepare statement for latest unread order message: " . $conn->error);
        }
    }


    // 4. Query specifically for UNREAD FEEDBACK NOTIFICATIONS (for the Feedback link)
    $query_unread_feedback = "SELECT COUNT(*) AS unread_feedback_count FROM notifications_admin WHERE admin_id = ? AND is_read = 0 AND is_feedback_notification = TRUE";
    $stmt_unread_feedback = $conn->prepare($query_unread_feedback);
    if ($stmt_unread_feedback) {
        $stmt_unread_feedback->bind_param("i", $admin_id);
        $stmt_unread_feedback->execute();
        $result_unread_feedback = $stmt_unread_feedback->get_result();
        $row_unread_feedback = $result_unread_feedback->fetch_assoc();
        $unread_feedback_notifications_count = $row_unread_feedback['unread_feedback_count'];
        $stmt_unread_feedback->close();
    } else {
        error_log("Failed to prepare statement for unread feedback notifications: " . $conn->error);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MSGM Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="/ecommerce/admin/css/admin_styles.css" rel="stylesheet">

    <style>
        /* Base styles for the fixed navbar itself */
        .navbar.bg-dark {
            min-height: 60px;
            padding-top: 0;
            padding-bottom: 0;
            display: flex;
            align-items: center;
        }

        body {
            padding-top: 60px;
        }

        /* Styles for the nav-links inside the navbar */
        .navbar-nav .nav-item .nav-link {
            position: relative; 
            display: flex;
            align-items: center;
            height: 60px;
            line-height: 1;
            padding-left: 1rem;
            padding-right: 1rem;
        }

        /* Styles for the bell icon specifically */
        .navbar-nav .nav-item .nav-link .fas.fa-bell {
            font-size: 1.2rem;
            margin-right: 0.25rem;
        }

        /* Custom CSS for the notification badge (for both bell and orders) */
        .notification-badge { /* Renamed for general use */
            padding: .2em .5em;
            font-size: 0.75em;
            line-height: 1;
            position: absolute;
            background-color: #dc3545; /* Bootstrap danger color */
            color: white;
            border-radius: 50%;
            top: 15px; /* Adjust this value to move the badge up/down */
            right: 10px; /* Adjust this value to move the badge left/right */
            transform: translate(50%, -50%); /* Fine-tune position relative to its top-right corner */
            z-index: 1;
            min-width: 1.5em;
            height: 1.5em;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">MSGM Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_customers.php') ? 'active' : ''; ?>" href="manage_customers.php">Customers</a></li>
                    <li class="nav-item">
                        <!-- Pass latest_unread_order_id as a GET parameter if available -->
                        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_orders.php') ? 'active' : ''; ?>"
                           href="manage_orders.php<?php echo ($latest_unread_order_id ? '?highlight_order_id=' . htmlspecialchars($latest_unread_order_id) : ''); ?>">
                            Orders
                            <?php if ($unread_order_notifications_count > 0): ?>
                                <span class="badge bg-danger rounded-pill notification-badge orders-badge"><?php echo $unread_order_notifications_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item"><a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'completed_orders.php') ? 'active' : ''; ?>" href="completed_orders.php">Completed</a></li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_feedback.php') ? 'active' : ''; ?>" href="manage_feedback.php">
                            Feedback
                            <?php if ($unread_feedback_notifications_count > 0): ?>
                                <span class="badge bg-danger rounded-pill notification-badge feedback-badge"><?php echo $unread_feedback_notifications_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item"><a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'manage_admins.php') ? 'active' : ''; ?>" href="manage_admins.php">Admins</a></li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_notifications.php') ? 'active' : ''; ?>" href="admin_notifications.php">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_notifications_count > 0): ?>
                                <span class="badge bg-danger rounded-pill notification-badge"><?php echo $unread_notifications_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
                <span class="navbar-text text-white me-3">
                    Logged in as: <?php echo htmlspecialchars($_SESSION['admin_name']); ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
