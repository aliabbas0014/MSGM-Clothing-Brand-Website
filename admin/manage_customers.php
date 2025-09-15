<?php
error_reporting(E_ALL); // Report all PHP errors
ini_set('display_errors', 1); // Display errors on the screen
session_start();
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}
include("../includes/db.php");

$customers = [];
$error_message = null;
$success_message = null;

// --- Handle Customer Deletion ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer_id'])) {
    $customer_id_to_delete = $_POST['delete_customer_id'];

    $conn->begin_transaction(); // Start transaction

    try {
        // Step 1: Get all order_ids for this customer
        $order_ids = [];
        $sql_get_order_ids = "SELECT order_id FROM orders WHERE customer_id = ?";
        $stmt_get_order_ids = $conn->prepare($sql_get_order_ids);
        if (!$stmt_get_order_ids) {
            throw new Exception("Database error preparing order ID fetch: " . $conn->error);
        }
        $stmt_get_order_ids->bind_param("i", $customer_id_to_delete);
        $stmt_get_order_ids->execute();
        $result_order_ids = $stmt_get_order_ids->get_result();
        while ($row = $result_order_ids->fetch_assoc()) {
            $order_ids[] = $row['order_id'];
        }
        $stmt_get_order_ids->close();

        // Step 2: Delete data from tables dependent on orders (if any orders exist)
        if (!empty($order_ids)) {
            $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
            $types = str_repeat('i', count($order_ids)); // 'i' for integer

            // Delete from orderdetails
            $sql_delete_orderdetails = "DELETE FROM orderdetails WHERE order_id IN ($placeholders)";
            $stmt_delete_orderdetails = $conn->prepare($sql_delete_orderdetails);
            if (!$stmt_delete_orderdetails) {
                throw new Exception("Database error preparing orderdetails delete: " . $conn->error);
            }
            $stmt_delete_orderdetails->bind_param($types, ...$order_ids);
            $stmt_delete_orderdetails->execute();
            $stmt_delete_orderdetails->close();

            // Delete from feedback (linked to order_id)
            $sql_delete_feedback_order = "DELETE FROM feedback WHERE order_id IN ($placeholders)";
            $stmt_delete_feedback_order = $conn->prepare($sql_delete_feedback_order);
            if (!$stmt_delete_feedback_order) {
                throw new Exception("Database error preparing feedback (order) delete: " . $conn->error);
            }
            $stmt_delete_feedback_order->bind_param($types, ...$order_ids);
            $stmt_delete_feedback_order->execute();
            $stmt_delete_feedback_order->close();

            // Delete from notifications_customer (linked to order_id)
            $sql_delete_notifications_order = "DELETE FROM notifications_customer WHERE order_id IN ($placeholders)";
            $stmt_delete_notifications_order = $conn->prepare($sql_delete_notifications_order);
            if (!$stmt_delete_notifications_order) {
                throw new Exception("Database error preparing notifications (order) delete: " . $conn->error);
            }
            $stmt_delete_notifications_order->bind_param($types, ...$order_ids);
            $stmt_delete_notifications_order->execute();
            $stmt_delete_notifications_order->close();
        }

        // Step 3: Delete orders placed by this customer (must be done after deleting order-related details)
        $sql_delete_orders = "DELETE FROM orders WHERE customer_id = ?";
        $stmt_delete_orders = $conn->prepare($sql_delete_orders);
        if (!$stmt_delete_orders) {
            throw new Exception("Database error preparing orders delete: " . $conn->error);
        }
        $stmt_delete_orders->bind_param("i", $customer_id_to_delete);
        $stmt_delete_orders->execute();
        $stmt_delete_orders->close();

        // Step 4: Finally, delete the customer record
        $sql_delete_customer = "DELETE FROM customer WHERE customer_id = ?";
        $stmt_delete_customer = $conn->prepare($sql_delete_customer);
        if (!$stmt_delete_customer) {
            throw new Exception("Database error preparing customer delete: " . $conn->error);
        }
        $stmt_delete_customer->bind_param("i", $customer_id_to_delete);
        if ($stmt_delete_customer->execute()) {
            $conn->commit(); // Commit the transaction
            $_SESSION['success_message'] = "Customer ID #{$customer_id_to_delete} and all associated data deleted permanently.";
        } else {
            throw new Exception("Error deleting customer: " . $stmt_delete_customer->error);
        }
        $stmt_delete_customer->close();

    } catch (Exception $e) {
        $conn->rollback(); // Rollback on error
        $_SESSION['error_message'] = "Deletion failed: " . $e->getMessage();
    }

    // Redirect to prevent form resubmission
    header("Location: manage_customers.php");
    exit();
}

// Fetch success/error messages from session (after potential redirect)
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}


// Fetch all customers from the database for display
$sql_fetch_customers = "SELECT customer_id, Name, Email, Phone, Address FROM customer ORDER BY customer_id DESC";
$result_fetch_customers = mysqli_query($conn, $sql_fetch_customers);

if ($result_fetch_customers) {
    while ($row = mysqli_fetch_assoc($result_fetch_customers)) {
        $customers[] = $row;
    }
} else {
    // Handle database error
    $error_message = "Error fetching customer data: " . mysqli_error($conn);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Manage Customers - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 70px;
        }
    </style>
</head>

<body>

    <?php include 'includes/admin_navbar.php'; ?>

    <div class="container mt-5">
        <h1>Manage Customers</h1>
        <p>Here you can view a list of all registered users on your website and permanently delete their accounts.</p>

        <?php if (isset($error_message) && $error_message): ?>
            <div class="alert alert-danger mt-3"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <?php if (isset($success_message) && $success_message): ?>
            <div class="alert alert-success mt-3"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (empty($customers)): ?>
            <div class="alert alert-info">No registered customers found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($customer['customer_id']); ?></td>
                                <td><?php echo htmlspecialchars($customer['Name']); ?></td>
                                <td><?php echo htmlspecialchars($customer['Email']); ?></td>
                                <td><?php echo htmlspecialchars($customer['Phone']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($customer['Address'])); ?></td>
                                <td>
                                    <form action="manage_customers.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="delete_customer_id" value="<?php echo htmlspecialchars($customer['customer_id']); ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('WARNING: Are you sure you want to PERMANENTLY delete customer <?php echo htmlspecialchars($customer['Name']); ?> (ID: <?php echo htmlspecialchars($customer['customer_id']); ?>)? This will delete ALL associated orders, order details, feedback, and notifications for their orders. This action cannot be undone!');">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>