<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}
include("../includes/db.php"); 

$message = ""; // Initialize message variable for feedback

// Check if a product ID is provided and is valid
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = mysqli_real_escape_string($conn, $_GET['id']);

    // Fetch existing product details from the 'product' table
    // Join with 'category' table to get the category name for display
    $sql_fetch_product = "SELECT p.*, c.CategoryName FROM product p JOIN category c ON p.category_id = c.category_id WHERE p.product_id = ?";
    $stmt_fetch = $conn->prepare($sql_fetch_product);
    if ($stmt_fetch) {
        $stmt_fetch->bind_param("i", $product_id);
        $stmt_fetch->execute();
        $result_fetch = $stmt_fetch->get_result();
        $product = $result_fetch->fetch_assoc();
        $stmt_fetch->close();

        // If product not found, redirect with an error
        if (!$product) {
            header("Location: dashboard.php?success=0&msg=" . urlencode("Product not found."));
            exit();
        }
    } else {
        $message = "<div class='alert alert-danger mt-3'>Database error during fetch: " . $conn->error . "</div>";
        $product = null; // Ensure $product is null if statement preparation failed
    }

} else {
    // If no valid ID is provided, redirect to dashboard with an error
    header("Location: dashboard.php?success=0&msg=" . urlencode("Invalid product ID provided."));
    exit();
}

// Handle form submission for updating the product
if (isset($_POST['update_product']) && $product) { // Only process if product data was fetched successfully
    $new_name = mysqli_real_escape_string($conn, $_POST['name']);
    $new_price = mysqli_real_escape_string($conn, $_POST['price']);
    $new_description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    $new_size = mysqli_real_escape_string($conn, $_POST['size'] ?? '');
    $new_category_id = mysqli_real_escape_string($conn, $_POST['category_id']); // Get the selected category ID

    $image_updated = false;
    $image_name = $product['Image']; // Default to current image name

    // Check if a new image file was uploaded
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = "../assets/category_images/"; 
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $image_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_name = time() . '_' . uniqid() . '.' . $image_extension; 
        $image_path = $upload_dir . $image_name;

        // Move the uploaded file
        if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
            // Delete the old image file if it exists and is different from the new one
            if (!empty($product['Image']) && file_exists($upload_dir . $product['Image']) && $product['Image'] != $image_name) {
                unlink($upload_dir . $product['Image']);
            }
            $image_updated = true;
        } else {
            $message = "<div class='alert alert-danger mt-3'>Image upload failed during update.</div>";
        }
    }

    // Prepare and execute the UPDATE query for the 'product' table
    $sql_update = "UPDATE product SET ProductName=?, Description=?, Price=?, Image=?, Size=?, category_id=? WHERE product_id=?";
    $stmt_update = $conn->prepare($sql_update);
    if ($stmt_update) {
        $stmt_update->bind_param("ssdssii", $new_name, $new_description, $new_price, $image_name, $new_size, $new_category_id, $product_id);

        if ($stmt_update->execute()) {
            header("Location: dashboard.php?success=1&msg=" . urlencode("Product updated successfully!"));
            exit();
        } else {
            $message = "<div class='alert alert-danger mt-3'>Database error during update: " . $stmt_update->error . "</div>";
        }
        $stmt_update->close();
    } else {
        $message = "<div class='alert alert-danger mt-3'>Database error: Could not prepare update statement: " . $conn->error . "</div>";
    }
}

// Fetch all categories to populate the dropdown for selecting a product's category
$all_categories = [];
$sql_all_cats = "SELECT category_id, CategoryName FROM category ORDER BY CategoryName";
$result_all_cats = mysqli_query($conn, $sql_all_cats);
if ($result_all_cats) {
    while($cat_row = mysqli_fetch_assoc($result_all_cats)) {
        $all_categories[] = $cat_row;
    }
} else {
    $message .= "<div class='alert alert-warning mt-3'>Could not fetch categories for dropdown: " . mysqli_error($conn) . "</div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Product: <?php echo htmlspecialchars($product['ProductName'] ?? 'Loading...'); ?></h2>
        <a href="dashboard.php" class="btn btn-secondary mb-3">Back to Dashboard</a>

        <?php echo $message; ?>

        <?php if ($product): // Display form only if product data was successfully fetched ?>
        <form action="edit_product.php?id=<?php echo htmlspecialchars($product_id); ?>" method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Product Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['ProductName']); ?>" required />
            </div>

            <div class="mb-3">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($product['Price']); ?>" required />
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($product['Description']); ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Size (e.g., S, M, L, XL)</label>
                <input type="text" name="size" class="form-control" value="<?php echo htmlspecialchars($product['Size']); ?>" />
            </div>

            <div class="mb-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($all_categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['category_id']) ?>" <?= ($cat['category_id'] == $product['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['CategoryName']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Current Image</label><br />
                <?php if (!empty($product['Image'])): ?>
                    <img src="../assets/category_images/<?php echo htmlspecialchars($product['Image']); ?>" alt="Current Image" width="150" height="150" class="mb-2 border rounded" />
                <?php else: ?>
                    <p>No current image available.</p>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Upload New Image (optional)</label>
                <input type="file" name="image" class="form-control" accept="image/*" />
                <small class="text-muted">Leave empty to keep existing image.</small>
            </div>

            <button type="submit" name="update_product" class="btn btn-primary">Update Product</button>
        </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
