<?php
session_start();
include('../includes/db.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin notifications
$query = "SELECT notification_id, message, is_read, created_at, status FROM notifications_admin WHERE admin_id = $admin_id ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>

<head>
    <title>Admin Notifications</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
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
            transition: background-color 0.3s ease;
        }

        .notification-card.unread {
            background-color: #e2f3ff;
            border-left: 5px solid #007bff;
        }

        .notification-card .timestamp {
            font-size: 0.85em;
            color: #6c757d;
        }

        .notification-card .message {
            margin-bottom: .5rem;
            white-space: normal;
        }

        .notification-card .order-link {
            color: #0d6efd;
            text-decoration: none;
        }

        .notification-card .order-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <?php include('includes/admin_navbar.php'); ?>

    <div class="container mt-4">
        <h2 class="mb-4">Admin Notifications</h2>

        <!-- Show messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <?php
        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $notification_id = $row['notification_id'];
                $is_read = $row['is_read'];
                $message = $row['message'];
                $created_at = $row['created_at'];

                $card_classes = 'notification-card';
                if ($is_read == 0) $card_classes .= ' unread';

                $message = preg_replace_callback(
                    '/by Customer #(\d+)/',
                    function ($matches) use ($conn) {
                        $customer_id = (int)$matches[1];
                        $stmt = $conn->prepare("SELECT name FROM customer WHERE customer_id = ?");
                        if ($stmt) {
                            $stmt->bind_param("i", $customer_id);
                            $stmt->execute();
                            $stmt->bind_result($customer_name);
                            if ($stmt->fetch()) {
                                $stmt->close();
                                return "by <b>" . htmlspecialchars($customer_name) . "</b>";
                            }
                            $stmt->close();
                        }
                        return $matches[0];
                    },
                    $message
                );

                $message = preg_replace_callback(
                    '/\(Order ID: <b>(\d+)<\/b>\)/',
                    function ($matches) {
                        $id = htmlspecialchars($matches[1]);
                        return "(Order ID: <a class='order-link' href='order_details.php?order_id={$id}'>#{$id}</a>)";
                    },
                    $message
                );

                $message = preg_replace_callback(
                    '/Order:? #(\d+)/',
                    function ($matches) {
                        $id = htmlspecialchars($matches[1]);
                        return "Order: <a class='order-link' href='order_details.php?order_id={$id}'>#{$id}</a>";
                    },
                    $message
                );

                // Make Feedback ID clickable
                $message = preg_replace_callback(
                    '/ID: #(\d+)/',
                    function ($matches) {
                        $id = htmlspecialchars($matches[1]);
                        return "ID: <a class='order-link' href='manage_feedback.php?id={$id}'>#{$id}</a>";
                    },
                    $message
                );

                // Highlight keywords
                $message = preg_replace('/\bNew order\b/i', "<span style='color: green; font-weight: bold;'>New order</span>", $message);
                $message = preg_replace('/\bplaced\b/i', "<span style='color: green; font-weight: bold;'>PLACED</span>", $message);
                $message = preg_replace('/\bcancel(?:led)?\b/i', "<span style='color: red; font-weight: bold;'>CANCELLED</span>", $message);
                $message = preg_replace('/\bfeedback\b/i', "<span style='color: purple; font-weight: bold;'>FEEDBACK</span>", $message);
                $message = preg_replace_callback(
                    '/from ([A-Za-z ]+)/i',
                    function ($matches) {
                        return "from <b>" . htmlspecialchars($matches[1]) . "</b>";
                    },
                    $message
                );

                echo "<div class='{$card_classes}'>
                    <div class='d-flex justify-content-between align-items-center'>
                        <div>
                            <p class='message mb-0'><i class='fas fa-bell me-2 text-info'></i> {$message}</p>
                            <span class='timestamp'>" . date('M d, Y H:i', strtotime($created_at)) . "</span>
                        </div>
                        <div>
                            <a href='delete_notification.php?id={$notification_id}' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this notification?\")'>
                                <i class='fas fa-trash'></i>
                            </a>
                        </div>
                    </div>
                </div>";

                // Mark as read
                if ($is_read == 0) {
                    mysqli_query($conn, "UPDATE notifications_admin SET is_read = 1 WHERE notification_id = $notification_id");
                }
            }
        } else {
            echo "<div class='alert alert-info text-center'>No notifications found.</div>";
        }
        ?>
    </div>

</body>

</html>
