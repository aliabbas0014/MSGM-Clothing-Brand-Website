<?php
session_start(); // Start session at the very beginning

include('../includes/db.php'); 

include('../includes/header.php'); 

// Ensure the user is logged in
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to view your order history.";
    header('Location: login.php?redirect=' . urlencode('my_orders.php'));
    exit();
}

$customer_id = $_SESSION['customer_id'];
$orders = [];

$sql_fetch_orders = "
    SELECT
        o.*,
        (
            SELECT p.ProductName
            FROM orderdetails od
            JOIN product p ON od.product_id = p.product_id
            WHERE od.order_id = o.order_id
            ORDER BY od.orderDetail_id ASC
            LIMIT 1
        ) AS first_product_name
    FROM
        orders o
    WHERE
        o.customer_id = ? AND o.customer_archive_status = 0
    ORDER BY
        o.OrderDate DESC, o.order_id DESC";

$stmt_fetch_orders = $conn->prepare($sql_fetch_orders);

if ($stmt_fetch_orders) {
    $stmt_fetch_orders->bind_param("i", $customer_id);
    $stmt_fetch_orders->execute();
    $result_fetch_orders = $stmt_fetch_orders->get_result();

    while ($row = $result_fetch_orders->fetch_assoc()) {
        $orders[] = $row;
    }
    $stmt_fetch_orders->close();
} else {
    $_SESSION['error_message'] = "Database error: Could not fetch orders. " . $conn->error;
}
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-center mb-0">My Order History</h2>
        <a href="customer_archived_orders.php" class="btn btn-outline-secondary">
            <i class="fas fa-box-archive me-2"></i>View Archived Orders
        </a>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success mt-3">
            <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger mt-3">
            <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <p class="text-center alert alert-info">You haven't placed any active orders yet or they are all archived. Start shopping!</p>
        <div class="text-center mt-4">
            <a href="../index.php" class="btn btn-primary btn-lg">Continue Shopping</a>
        </div>
    <?php else: ?>
        <form action="customer_process_archive.php" method="POST" onsubmit="return confirm('Are you sure you want to archive selected orders? They will be hidden from this list.');">
            <div class="d-flex justify-content-end mb-3">
                <button type="submit" class="btn btn-warning" name="archive_selected">
                    <i class="fas fa-archive me-2"></i>Archive Selected
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAllOrders"></th>
                            <th>Order ID</th>
                            <th>Order Name</th>
                            <th>Order Date</th>
                            <th>Total Amount</th>
                            <th>Payment Status</th>
                            <th>Order Status</th>
                            <th>Payment Method</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><input type="checkbox" name="order_ids[]" value="<?php echo htmlspecialchars($order['order_id']); ?>"></td>
                                <td>#<?php echo htmlspecialchars($order['order_id']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($order['first_product_name'] ?: 'No items yet'); ?>
                                </td>
                                <td><?php echo htmlspecialchars(date('M d, Y', strtotime($order['OrderDate']))); ?></td>
                                <td>Rs. <?php echo htmlspecialchars(number_format($order['TotalAmount'], 2)); ?></td>
                                <td><span class="badge bg-<?php
                                    if ($order['PaymentStatus'] == 'Pending') echo 'warning';
                                    else if ($order['PaymentStatus'] == 'Completed') echo 'success';
                                    else if ($order['PaymentStatus'] == 'Cancelled') echo 'danger';
                                    else echo 'info';
                                    ?>"><?php echo htmlspecialchars($order['PaymentStatus']); ?></span></td>
                                <td><span class="badge bg-<?php
                                    if ($order['OrderStatus'] == 'Pending') echo 'secondary';
                                    else if ($order['OrderStatus'] == 'Confirmed') echo 'primary';
                                    else if ($order['OrderStatus'] == 'Shipped') echo 'info';
                                    else if ($order['OrderStatus'] == 'Delivered') echo 'success';
                                    else if ($order['OrderStatus'] == 'Cancelled') echo 'danger';
                                    else echo 'light text-dark';
                                    ?>"><?php echo htmlspecialchars($order['OrderStatus'] ?: 'N/A'); ?></span></td>
                                <td><?php echo htmlspecialchars($order['PaymentMethod'] ?: 'N/A'); ?></td>
                                <td>
                                    <a href="order_details.php?order_id=<?php echo htmlspecialchars($order['order_id']); ?>" class="btn btn-info btn-sm">View Details</a>
                                    <?php
                                    // Feedback button logic: only show for 'Delivered' orders
                                    if ($order['OrderStatus'] == 'Delivered') {
                                        $feedback_exists_sql = "SELECT COUNT(*) FROM feedback WHERE order_id = ? AND customer_id = ?";
                                        $stmt_feedback_check = $conn->prepare($feedback_exists_sql);
                                        if ($stmt_feedback_check) {
                                            $stmt_feedback_check->bind_param("ii", $order['order_id'], $customer_id);
                                            $stmt_feedback_check->execute();
                                            $stmt_feedback_check->bind_result($feedback_count);
                                            $stmt_feedback_check->fetch();
                                            $stmt_feedback_check->close();

                                            if ($feedback_count == 0) {
                                                echo '<a href="feedback_form.php?order_id=' . htmlspecialchars($order['order_id']) . '" class="btn btn-success btn-sm ms-2"><i class="fas fa-comment-dots"></i> Give Feedback</a>';
                                            } else {
                                                echo '<span class="badge bg-secondary ms-2"><i class="fas fa-check"></i> Feedback Given</span>';
                                            }
                                        } else {
                                            echo '<span class="text-danger ms-2">Error checking feedback.</span>';
                                        }
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php
// Close the database connection at the very end of the script
if ($conn) {
    $conn->close();
}
?>
<script>
    document.getElementById('selectAllOrders').addEventListener('change', function(e) {
        const checkboxes = document.querySelectorAll('input[name="order_ids[]"]');
        for (let i = 0; i < checkboxes.length; i++) {
            checkboxes[i].checked = e.target.checked;
        }
    });
</script>