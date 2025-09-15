<?php
session_start();
include('../includes/db.php'); 

// Ensure customer is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to submit feedback.";
    header('Location: login.php?redirect=' . urlencode('my_orders.php'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $comment = $_POST['comment'] ?? null;
    $feedback_date = date('Y-m-d H:i:s'); // Current timestamp

    // IMPORTANT: Get customer_id DIRECTLY from session, not $_POST
    $customer_id = $_SESSION['customer_id'];

    // Sanitize inputs AFTER fetching them.
    $order_id = filter_var($order_id, FILTER_SANITIZE_NUMBER_INT);
    $rating = filter_var($rating, FILTER_SANITIZE_NUMBER_INT);
    $comment = filter_var($comment, FILTER_SANITIZE_STRING);

    // Validate inputs
    // Added a check for empty($comment) here as it's typically required
    if (!$order_id || !is_numeric($rating) || $rating < 1 || $rating > 5 || empty($comment)) {
        $_SESSION['error_message'] = "Invalid feedback submission. Please fill all fields correctly.";
        header('Location: feedback_form.php?order_id=' . htmlspecialchars($order_id));
        exit();
    }

    $product_id = null;
    // For simplicity, let's pick the first product_id from orderdetails for the feedback table.
    $sql_get_product = "SELECT product_id FROM orderdetails WHERE order_id = ? LIMIT 1";
    $stmt_get_product = $conn->prepare($sql_get_product);
    if ($stmt_get_product) {
        $stmt_get_product->bind_param("i", $order_id);
        $stmt_get_product->execute();
        $stmt_get_product->bind_result($fetched_product_id);
        $stmt_get_product->fetch();
        $stmt_get_product->close();
        $product_id = $fetched_product_id;
    }

    if (!$product_id) {
        $_SESSION['error_message'] = "Could not find a product associated with this order to submit feedback.";
        header('Location: feedback_form.php?order_id=' . htmlspecialchars($order_id));
        exit();
    }

    // Check if feedback already exists for this order/customer to prevent duplicates
    $feedback_exists_sql = "SELECT COUNT(*) FROM feedback WHERE order_id = ? AND customer_id = ?";
    $stmt_feedback_check = $conn->prepare($feedback_exists_sql);
    if ($stmt_feedback_check) {
        $stmt_feedback_check->bind_param("ii", $order_id, $customer_id); // Use $customer_id from session
        $stmt_feedback_check->execute();
        $stmt_feedback_check->bind_result($feedback_count);
        $stmt_feedback_check->fetch();
        $stmt_feedback_check->close();

        if ($feedback_count > 0) {
            $_SESSION['error_message'] = "You have already submitted feedback for this order.";
            header('Location: my_orders.php');
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Database error checking existing feedback.";
        header('Location: my_orders.php'); // Redirect even on error for existing feedback check
        exit();
    }

    // Start a transaction to ensure both feedback and notification are saved or neither
    $conn->begin_transaction();

    try {
        // Insert feedback into the database
        $sql_insert_feedback = "INSERT INTO feedback (customer_id, product_id, order_id, FeedbackDate, Comment, Rating, is_archived, is_new) VALUES (?, ?, ?, ?, ?, ?, FALSE, TRUE)";
        $stmt_insert = $conn->prepare($sql_insert_feedback);

        if (!$stmt_insert) {
            throw new Exception("Database error preparing feedback submission: " . $conn->error);
        }

        // Bind parameters: customer_id (i), product_id (i), order_id (i), FeedbackDate (s), Comment (s), Rating (i)
        // Corrected bind_param: 's' for $comment
        $stmt_insert->bind_param("iiisss", $customer_id, $product_id, $order_id, $feedback_date, $comment, $rating);

        if (!$stmt_insert->execute()) {
            throw new Exception("Error submitting feedback: " . $stmt_insert->error);
        }

        $new_feedback_id = $conn->insert_id; // Get the ID of the newly inserted feedback
        $stmt_insert->close();

        // --- Create Admin Notification ---
        $admin_ids_to_notify = [];
        $sql_get_admins = "SELECT admin_id FROM admin WHERE status = 'active'";
        $result_admins = $conn->query($sql_get_admins);
        if ($result_admins) {
            while ($row = $result_admins->fetch_assoc()) {
                $admin_ids_to_notify[] = $row['admin_id'];
            }
        }

        if (!empty($admin_ids_to_notify)) {
            $customer_name = "Unknown Customer";
            $sql_get_customer_name = "SELECT Name FROM customer WHERE customer_id = ?";
            $stmt_get_customer_name = $conn->prepare($sql_get_customer_name);
            if ($stmt_get_customer_name) {
                $stmt_get_customer_name->bind_param("i", $customer_id);
                $stmt_get_customer_name->execute();
                $stmt_get_customer_name->bind_result($fetched_customer_name);
                $stmt_get_customer_name->fetch();
                $stmt_get_customer_name->close();
                if ($fetched_customer_name) {
                    $customer_name = $fetched_customer_name;
                }
            }

            $product_name = "Unknown Product";
            $sql_get_product_name = "SELECT ProductName FROM product WHERE product_id = ?";
            $stmt_get_product_name = $conn->prepare($sql_get_product_name);
            if ($stmt_get_product_name) {
                $stmt_get_product_name->bind_param("i", $product_id);
                $stmt_get_product_name->execute();
                $stmt_get_product_name->bind_result($fetched_product_name);
                $stmt_get_product_name->fetch();
                $stmt_get_product_name->close();
                if ($fetched_product_name) {
                    $product_name = $fetched_product_name;
                }
            }

            $notification_message = "New feedback from {$customer_name} (ID: #{$new_feedback_id}) for Product: {$product_name} (Order: #{$order_id}).";

            $sql_insert_notification = "INSERT INTO notifications_admin (admin_id, message, status, feedback_id, is_feedback_notification, created_at) VALUES (?, ?, 'unread', ?, TRUE, NOW())";
            $stmt_insert_notification = $conn->prepare($sql_insert_notification);

            if ($stmt_insert_notification) {
                foreach ($admin_ids_to_notify as $admin_id_to_notify) {
                    $stmt_insert_notification->bind_param("isi", $admin_id_to_notify, $notification_message, $new_feedback_id);
                    $stmt_insert_notification->execute();
                }
                $stmt_insert_notification->close();
            } else {
                error_log("Failed to prepare statement for inserting feedback notification: " . $conn->error);
            }
        }

        $conn->commit(); // Commit the transaction if everything was successful
        $_SESSION['success_message'] = "Thank you for your feedback!";
        header('Location: my_orders.php');
        exit();

    } catch (Exception $e) {
        $conn->rollback(); // Rollback on any error
        $_SESSION['error_message'] = "Failed to submit feedback: " . $e->getMessage();
        header('Location: feedback_form.php?order_id=' . htmlspecialchars($order_id));
        exit();
    }

} else {
    // If not a POST request, redirect
    header('Location: my_orders.php');
    exit();
}

// Close the database connection at the very end
if ($conn) {
    $conn->close();
}
?>