<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['admin_email'])) {
    $_SESSION['error_message'] = "Please log in to archive orders.";
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); 

$redirect_page = "completed_orders.php"; // Default redirect

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_selected_batch']) && !empty($_POST['selected_orders'])) {
    // Handle batch archiving
    $order_ids = $_POST['selected_orders'];
    $safe_order_ids = array_map('intval', $order_ids);
    $ids_string = implode(',', $safe_order_ids);

    $conn->begin_transaction();

    try {
        // MODIFIED: Update admin_archive_status to 1
        $sql = "UPDATE orders SET admin_archive_status = 1 WHERE order_id IN ($ids_string)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            throw new Exception("Database error preparing statement: " . $conn->error);
        }

        if ($stmt->execute()) {
            $conn->commit();
            $_SESSION['success_message'] = count($safe_order_ids) . " order(s) successfully archived.";
        } else {
            throw new Exception("Error archiving orders: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = $e->getMessage();
    }
}
else {
    $_SESSION['error_message'] = "No orders selected for archiving or invalid request.";
}

// Close database connection
if ($conn) {
    $conn->close();
}

header("Location: " . $redirect_page); // Redirect back to the relevant admin page
exit();
?>