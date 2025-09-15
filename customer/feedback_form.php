<?php
session_start();
include('../includes/db.php'); 
include('../includes/header.php');

// Ensure customer is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to submit feedback.";
    header('Location: login.php?redirect=' . urlencode('my_orders.php')); // Redirect to login, then back to orders
    exit();
}

$customer_id = $_SESSION['customer_id'];
$order_id = $_GET['order_id'] ?? null;
$order_details = null;
$error_message = null;

if (!$order_id) {
    $_SESSION['error_message'] = "No order specified for feedback.";
    header('Location: my_orders.php');
    exit();
}

// Verify the order belongs to the customer and is in a "feedback-eligible" status
$sql_verify_order = "
    SELECT order_id, OrderStatus
    FROM orders
    WHERE order_id = ? AND customer_id = ? AND (OrderStatus = 'Confirmed' OR OrderStatus = 'Delivered')";
$stmt_verify = $conn->prepare($sql_verify_order);
if ($stmt_verify) {
    $stmt_verify->bind_param("ii", $order_id, $customer_id);
    $stmt_verify->execute();
    $result_verify = $stmt_verify->get_result();
    $order_details = $result_verify->fetch_assoc();
    $stmt_verify->close();

    if (!$order_details) {
        $_SESSION['error_message'] = "Order not found or not eligible for feedback.";
        header('Location: my_orders.php');
        exit();
    }
} else {
    $error_message = "Database error verifying order: " . $conn->error;
}

// Check if feedback already exists for this order/customer
$feedback_exists_sql = "SELECT COUNT(*) FROM feedback WHERE order_id = ? AND customer_id = ?";
$stmt_feedback_check = $conn->prepare($feedback_exists_sql);
if ($stmt_feedback_check) {
    $stmt_feedback_check->bind_param("ii", $order_id, $customer_id);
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
    $error_message = "Database error checking existing feedback: " . $conn->error;
}

// Close connection before HTML output
if ($conn) {
    $conn->close();
}
?>

<div class="container my-5">
    <h2 class="text-center mb-4">Submit Feedback for Order #<?php echo htmlspecialchars($order_id); ?></h2>

    <?php if ($error_message): ?>
        <div class="alert alert-danger mt-3"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if ($order_details): ?>
        <div class="card p-4 shadow-sm">
            <form action="process_feedback.php" method="POST">
                <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order_id); ?>">
                <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_id); ?>">
                
                <div class="mb-3">
                    <label for="rating" class="form-label">Rating:</label>
                    <select class="form-select" id="rating" name="rating" required>
                        <option value="">Select a rating</option>
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very Good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="comment" class="form-label">Comments:</label>
                    <textarea class="form-control" id="comment" name="comment" rows="5" placeholder="Tell us about your experience..." required></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Submit Feedback</button>
                <a href="my_orders.php" class="btn btn-secondary ms-2">Cancel</a>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php include('../includes/footer.php'); ?>