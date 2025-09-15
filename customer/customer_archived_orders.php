<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = "Please log in to view your archived orders.";
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); 
include("../includes/header.php"); 

$customer_id = $_SESSION['customer_id'];
$archived_orders = [];
$error_message = null;
$success_message = null;

// Fetch success/error messages from session, if any
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Clear it after displaying
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']); // Clear it after displaying
}

$sql = "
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
        o.customer_id = ? AND o.customer_archive_status = 1
    ORDER BY
        o.OrderDate DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $archived_orders[] = $row;
    }
    $stmt->free_result();
    $stmt->close();
} else {
    $error_message = "Error fetching archived orders: " . $conn->error;
}

// Close database connection
if ($conn) {
    $conn->close();
}
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-center mb-0"><i class="fas fa-box-archive me-2"></i>My Archived Orders</h2>
        <a href="my_orders.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i>Back to My Orders
        </a>
    </div>

    <?php if ($error_message): ?>
        <div class="alert alert-danger mt-3"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div class="alert alert-success mt-3"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <?php if (empty($archived_orders)): ?>
        <p class="text-center alert alert-info">You have no archived orders.</p>
    <?php else: ?>
        <form action="customer_process_unarchive.php" method="POST" onsubmit="return confirm('Are you sure you want to unarchive selected orders? They will return to your main order history.');">
            <div class="d-flex justify-content-end mb-3">
                <button type="submit" class="btn btn-primary" name="unarchive_selected">
                    <i class="fas fa-undo me-2"></i>Unarchive Selected
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAllArchivedOrders"></th>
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
                        <?php foreach ($archived_orders as $order): ?>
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
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>

    <?php endif; ?>
</div>

<script>
    document.getElementById('selectAllArchivedOrders').addEventListener('change', function(e) {
        const checkboxes = document.querySelectorAll('input[name="order_ids[]"]');
        for (let i = 0; i < checkboxes.length; i++) {
            checkboxes[i].checked = e.target.checked;
        }
    });
</script>