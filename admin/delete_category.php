<?php
session_start(); 
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}

include("../includes/db.php"); 

// Check if a category ID is provided and is valid
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $category_id = mysqli_real_escape_string($conn, $_GET['id']);

    $msg = "";
    $success = false;

    // --- IMPORTANT: Check for associated products first ---
    $sql_check_products = "SELECT COUNT(*) AS product_count FROM product WHERE category_id = ?";
    $stmt_check_products = $conn->prepare($sql_check_products);

    if ($stmt_check_products) {
        $stmt_check_products->bind_param("i", $category_id);
        $stmt_check_products->execute();
        $result_check_products = $stmt_check_products->get_result();
        $row_check_products = $result_check_products->fetch_assoc();
        $stmt_check_products->close();

        if ($row_check_products['product_count'] > 0) {
            // Products exist in this category, prevent deletion
            $msg = "This category cannot be deleted because it has " . $row_check_products['product_count'] . " associated product(s). Please delete all products in this category first.";
            $success = false; // Explicitly set to false for error scenario
        } else {
            // No products found, proceed with deletion
            $conn->begin_transaction(); // Start transaction for safe deletion
            try {
                // 1. Get the image filename before deleting the category record
                $sql_get_image = "SELECT image_filename FROM category WHERE category_id = ?";
                $stmt_get_image = $conn->prepare($sql_get_image);
                if (!$stmt_get_image) {
                    throw new Exception("Database error: Could not prepare image fetch statement: " . $conn->error);
                }
                $stmt_get_image->bind_param("i", $category_id);
                $stmt_get_image->execute();
                $result_image = $stmt_get_image->get_result();
                $category_image = $result_image->fetch_assoc();
                $stmt_get_image->close();

                // 2. Delete the category from the 'category' table
                $sql_delete_category = "DELETE FROM category WHERE category_id = ?";
                $stmt_delete_category = $conn->prepare($sql_delete_category);
                if (!$stmt_delete_category) {
                    throw new Exception("Database error: Could not prepare delete statement for category: " . $conn->error);
                }
                $stmt_delete_category->bind_param("i", $category_id);

                if ($stmt_delete_category->execute()) {
                    // Category record deleted successfully
                    $success = true;
                    $msg = "Category deleted successfully!";

                    // 3. If category record deleted, also delete the image file
                    if ($category_image && !empty($category_image['image_filename'])) {
                        $image_path = "../assets/category_images/" . $category_image['image_filename']; // Ensure path is correct
                        if (file_exists($image_path)) {
                            unlink($image_path); // Delete the actual image file
                        } else {
                            error_log("Warning: Category image file not found at " . $image_path);
                        }
                    }
                } else {
                    throw new Exception("Error deleting category record: " . $stmt_delete_category->error);
                }
                $stmt_delete_category->close();

                $conn->commit(); // All queries successful, commit
            } catch (Exception $e) {
                $conn->rollback(); // An error occurred, rollback
                $msg = "Error deleting category: " . $e->getMessage();
                $success = false;
                error_log($msg); // Log the detailed error
            }
        }
    } else {
        $msg = "Database error: Could not prepare product count statement: " . $conn->error;
        $success = false;
    }

    // Redirect to dashboard with appropriate message
    header("Location: dashboard.php?success=" . ($success ? 1 : 0) . "&msg=" . urlencode($msg));
    exit();

} else {
    // If no valid ID is provided, redirect with an error
    header("Location: dashboard.php?success=0&msg=" . urlencode("Invalid category ID for deletion."));
    exit();
}
?>
