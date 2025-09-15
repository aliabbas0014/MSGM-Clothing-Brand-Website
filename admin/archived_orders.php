<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); // Database connection 

$archived_orders = [];
$error_message = null;
$success_message = null;

// Fetch success/error messages from GET parameters
if (isset($_GET['success'])) {
    $success_message = htmlspecialchars($_GET['success']);
}
if (isset($_GET['error'])) {
    $error_message = htmlspecialchars($_GET['error']);
}

// NOTE: Unarchiving POST/GET logic has been moved to process_unarchive.php
// This display page should only fetch data.

// Fetch orders where admin_archive_status is 1
$sql = "
    SELECT
        o.order_id,
        o.OrderDate,
        o.TotalAmount,
        o.OrderStatus,
        o.PaymentStatus,
        c.Name AS customer_name,
        c.Email AS customer_email
    FROM
        orders o
    JOIN
        customer c ON o.customer_id = c.customer_id
    WHERE
        o.admin_archive_status = 1
    ORDER BY
        o.OrderDate DESC, o.order_id DESC"; // Added order_id to order by

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $archived_orders[] = $row;
    }
    $stmt->close();
} else {
    $error_message = "Error fetching archived orders: " . $conn->error;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Orders - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 70px;
        }

        .badge {
            font-size: 0.9em;
            padding: 0.5em 0.8em;
            border-radius: 0.4rem;
        }
    </style>
</head>

<body>
    <?php include 'includes/admin_navbar.php'; ?>

    <div class="container mt-5">
        <h2 class="mb-4"><i class="fas fa-box-archive me-2"></i>Archived Orders</h2>

        <?php if ($error_message): ?>
            <div class="alert alert-danger mt-3 alert-dismissible fade show" role="alert" id="alertMessage">
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="alert alert-success mt-3 alert-dismissible fade show" role="alert" id="alertMessage">
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($archived_orders)): ?>
            <div class="alert alert-info text-center mt-4" role="alert">
                No orders have been archived by the admin.
            </div>
        <?php else: ?>
            <form action="process_unarchive.php" method="POST" id="archived_orders_form" onsubmit="return confirm('Are you sure you want to unarchive selected orders?');">
                <div class="text-end mb-3">
                    <div class="mb-2">
                        <a href="completed_orders.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i> Back to Completed Orders
                        </a>
                    </div>
                    <div>
                        <button type="submit" name="unarchive_selected_batch" class="btn btn-primary" id="unarchiveSelectedBtn" disabled>
                            <i class="fas fa-undo me-2"></i> Unarchive Selected
                        </button>
                    </div>
                </div>

                <div class="table-responsive mt-4">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAllArchivedOrders"></th>
                                <th>Order ID</th>
                                <th>Customer Name</th>
                                <th>Customer Email</th>
                                <th>Order Date</th>
                                <th>Total Amount</th>
                                <th>Order Status</th>
                                <th>Payment Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($archived_orders as $order): ?>
                                <tr>
                                    <td><input type="checkbox" name="selected_orders[]" value="<?php echo htmlspecialchars($order['order_id']); ?>" class="order-checkbox"></td>
                                    <td><?php echo htmlspecialchars($order['order_id']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_email']); ?></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($order['OrderDate']))); ?></td>
                                    <td>Rs. <?php echo htmlspecialchars(number_format($order['TotalAmount'], 2)); ?></td>
                                    <td>
                                        <span class="badge bg-<?php
                                            if ($order['OrderStatus'] == 'Delivered') echo 'success';
                                            else if ($order['OrderStatus'] == 'Cancelled') echo 'danger';
                                            else echo 'secondary';
                                            ?>">
                                            <?php echo htmlspecialchars($order['OrderStatus']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php
                                            if ($order['PaymentStatus'] == 'Completed') echo 'success';
                                            else if ($order['PaymentStatus'] == 'Cancelled') echo 'danger';
                                            else echo 'warning';
                                            ?>">
                                            <?php echo htmlspecialchars($order['PaymentStatus']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="order_details.php?order_id=<?php echo htmlspecialchars($order['order_id']); ?>" class="btn btn-sm btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('selectAllArchivedOrders');
            const orderCheckboxes = document.querySelectorAll('.order-checkbox');
            const unarchiveSelectedBtn = document.getElementById('unarchiveSelectedBtn');
            const alertMessage = document.getElementById('alertMessage');

            function updateUnarchiveButtonState() {
                const checkedCount = document.querySelectorAll('.order-checkbox:checked').length;
                if (unarchiveSelectedBtn) {
                    unarchiveSelectedBtn.disabled = checkedCount === 0;
                }
            }

            orderCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateUnarchiveButtonState);
            });

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    orderCheckboxes.forEach(checkbox => {
                        checkbox.checked = selectAllCheckbox.checked;
                    });
                    updateUnarchiveButtonState();
                });
            }

            updateUnarchiveButtonState(); // Initial state check

            // Automatic dismissal for alerts
            if (alertMessage) {
                setTimeout(function() {
                    const bsAlert = bootstrap.Alert.getInstance(alertMessage) || new bootstrap.Alert(alertMessage);
                    bsAlert.close();
                }, 3000); // 3 seconds
            }
        });
    </script>
</body>

</html>