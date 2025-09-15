<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}
include("../includes/db.php"); 

// Check if a product ID is provided and is valid
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = mysqli_real_escape_string($conn, $_GET['id']);

    // Start a transaction to ensure data integrity
    $conn->begin_transaction(); // Use OOP style for transactions

    $success = false;
    $msg = "";

    try {
        // 1. Get the image filename before attempting any deletions
        $sql_get_image = "SELECT Image FROM product WHERE product_id = ?";
        $stmt_get_image = $conn->prepare($sql_get_image);
        if (!$stmt_get_image) {
            throw new Exception("Database error: Could not prepare image fetch statement: " . $conn->error);
        }
        $stmt_get_image->bind_param("i", $product_id);
        $stmt_get_image->execute();
        $result_image = $stmt_get_image->get_result();
        $product_image = $result_image->fetch_assoc();
        $stmt_get_image->close();

        // 2. Delete related records in 'feedback' table first
        $sql_delete_feedback = "DELETE FROM feedback WHERE product_id = ?";
        $stmt_delete_feedback = $conn->prepare($sql_delete_feedback);
        if (!$stmt_delete_feedback) {
            throw new Exception("Database error: Could not prepare delete statement for feedback: " . $conn->error);
        }
        $stmt_delete_feedback->bind_param("i", $product_id);
        $stmt_delete_feedback->execute();
        $stmt_delete_feedback->close();

        // 3. Delete related records in 'cartitem' table
        $sql_delete_cartitem = "DELETE FROM cartitem WHERE product_id = ?";
        $stmt_delete_cartitem = $conn->prepare($sql_delete_cartitem);
        if (!$stmt_delete_cartitem) {
            throw new Exception("Database error: Could not prepare delete statement for cartitem: " . $conn->error);
        }
        $stmt_delete_cartitem->bind_param("i", $product_id);
        $stmt_delete_cartitem->execute();
        $stmt_delete_cartitem->close();

        // 4. Delete related records in 'orderdetails' table
        // Note: Deleting from orderdetails might leave orphaned rows in 'orders' if not handled.
        // For simplicity, I am deleting direct dependencies of product. If you want to handle
        // orphaned orders, you'd need more complex logic (e.g., set order to 'incomplete', or delete order if no other items remain).
        // For now, I only handle direct foreign key constraints from 'product'.
        $sql_delete_orderdetails = "DELETE FROM orderdetails WHERE product_id = ?";
        $stmt_delete_orderdetails = $conn->prepare($sql_delete_orderdetails);
        if (!$stmt_delete_orderdetails) {
            throw new Exception("Database error: Could not prepare delete statement for orderdetails: " . $conn->error);
        }
        $stmt_delete_orderdetails->bind_param("i", $product_id);
        $stmt_delete_orderdetails->execute();
        $stmt_delete_orderdetails->close();


        // 5. Finally, delete the product from the 'product' table
        $sql_delete_product = "DELETE FROM product WHERE product_id = ?";
        $stmt_delete_product = $conn->prepare($sql_delete_product);
        if (!$stmt_delete_product) {
            throw new Exception("Database error: Could not prepare delete statement for product: " . $conn->error);
        }
        $stmt_delete_product->bind_param("i", $product_id);

        if ($stmt_delete_product->execute()) {
            // Product record deleted successfully
            $success = true;
            $msg = "Product and all related data deleted successfully!";

            // Delete the image file
            if ($product_image && !empty($product_image['Image'])) {
                $image_path = "../assets/category_images/" . $product_image['Image'];
                if (file_exists($image_path)) {
                    unlink($image_path); // Delete the actual image file
                } else {
                    error_log("Warning: Product image file not found at " . $image_path);
                }
            }
        } else {
            throw new Exception("Error deleting product record: " . $stmt_delete_product->error);
        }
        $stmt_delete_product->close();

        $conn->commit(); // All queries successful, commit
    } catch (Exception $e) {
        $conn->rollback(); // An error occurred, rollback
        $msg = "Error: " . $e->getMessage();
        $success = false;
        error_log($msg); // Log the detailed error
    }

    // Redirect with the result
    header("Location: dashboard.php?success=" . ($success ? 1 : 0) . "&msg=" . urlencode($msg));
    exit();

} else {
    // If no valid ID is provided, redirect with an error
    header("Location: dashboard.php?success=0&msg=" . urlencode("Invalid product ID for deletion."));
    exit();
}
?>
