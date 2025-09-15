<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../includes/db.php'); // Database connection
include('../includes/header.php'); // Customer header

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to view feedback.";
    header('Location: login.php?redirect=' . urlencode('view_feedback.php'));
    exit();
}

$customer_id = $_SESSION['customer_id'];
$feedbacks = [];
$error_message = null;

// Fetch all feedbacks for the logged-in customer
$sql = "
    SELECT
        f.feedback_id,
        f.order_id,
        f.rating,
        f.Comment,
        f.FeedbackDate,
        o.OrderDate,
        o.TotalAmount,
        o.OrderStatus,
        p.ProductName
    FROM
        feedback f
    JOIN
        orders o ON f.order_id = o.order_id
    JOIN
        orderdetails od ON o.order_id = od.order_id
    JOIN
        product p ON od.product_id = p.product_id
    WHERE
        f.customer_id = ?
    GROUP BY
        f.feedback_id
    ORDER BY
        f.FeedbackDate DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $feedbacks = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $error_message = "Database error: " . $conn->error;
}

$conn->close();
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-center mb-0"><i class="fas fa-comment-dots me-2"></i>My Feedback</h2>
        <a href="my_profile.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i>Back to Profile
        </a>
    </div>

    <?php if ($error_message): ?>
        <div class="alert alert-danger mt-3"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <?php if (!empty($feedbacks)): ?>
        <?php foreach ($feedbacks as $feedback): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Feedback for Order #<?php echo htmlspecialchars($feedback['order_id']); ?></h5>
                </div>
                <div class="card-body">
                    <p><strong>Product Name:</strong> <?php echo htmlspecialchars($feedback['ProductName']); ?></p>
                    <p><strong>Order Date:</strong> <?php echo htmlspecialchars(date('M d, Y', strtotime($feedback['OrderDate']))); ?></p>
                    <p><strong>Total Amount:</strong> Rs. <?php echo htmlspecialchars(number_format($feedback['TotalAmount'], 2)); ?></p>
                    <p><strong>Order Status:</strong> <span class="badge bg-<?php
                        if ($feedback['OrderStatus'] == 'Delivered') echo 'success';
                        else if ($feedback['OrderStatus'] == 'Cancelled') echo 'danger';
                        else echo 'secondary';
                        ?>"><?php echo htmlspecialchars($feedback['OrderStatus']); ?></span></p>
                    <hr>
                    <p><strong>Rating:</strong>
                        <?php
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $feedback['rating']) {
                                echo '<i class="fas fa-star text-warning"></i>';
                            } else {
                                echo '<i class="far fa-star text-secondary"></i>';
                            }
                        }
                        ?>
                    </p>
                    <p><strong>Comment:</strong> <?php echo nl2br(htmlspecialchars($feedback['Comment'])); ?></p>
                    <p class="text-muted small">Submitted on: <?php echo htmlspecialchars(date('M d, Y H:i', strtotime($feedback['FeedbackDate']))); ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info text-center mt-4" role="alert">
            You have not submitted any feedback yet.
        </div>
    <?php endif; ?>
</div>
