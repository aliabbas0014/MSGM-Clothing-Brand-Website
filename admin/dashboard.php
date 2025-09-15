<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}
include("../includes/db.php"); 

// This variable will now primarily hold the message before redirecting
$message = "";

if (isset($_POST['submit'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $categoryType = mysqli_real_escape_string($conn, $_POST['type']);

    $description = '';
    if (isset($_POST['description'])) {
        $description = trim($_POST['description']);
        $description = mysqli_real_escape_string($conn, $description);
    }

    $size = mysqli_real_escape_string($conn, $_POST['size'] ?? '');

    // --- NEW PRICE VALIDATION LOGIC ---
    if ((float)$price < 0) {
        // Set message and redirect for negative price error
        header("Location: dashboard.php?success=0&msg=" . urlencode("Error: Price cannot be negative. Please enter a valid price."));
        exit();
    }

    // Define valid combinations for category name and type
    $validPairs = [
        ['name' => 'Formal', 'type' => 'Formal'],
        ['name' => 'Party', 'type' => 'Party'],
        ['name' => 'Wedding', 'type' => 'Wedding'],
        ['name' => 'Formal', 'type' => 'Home'],
        ['name' => 'Party', 'type' => 'Home'],
        ['name' => 'Wedding', 'type' => 'Home'],
    ];

    function isValidPair($name, $type, $validPairs)
    {
        foreach ($validPairs as $pair) {
            if (strcasecmp($pair['name'], $name) === 0 && strcasecmp($pair['type'], $type) === 0) {
                return true;
            }
        }
        return false;
    }

    if (!isValidPair($name, $categoryType, $validPairs)) {
        // Set message and redirect for invalid name/type combination error
        header("Location: dashboard.php?success=0&msg=" . urlencode("Error: The name '" . htmlspecialchars($name) . "' is not valid for the category type '" . htmlspecialchars($categoryType) . "'. Please select a correct combination."));
        exit();
    }

    $image = $_FILES['image']['name'];
    $tmp = $_FILES['image']['tmp_name'];

    $upload_dir = "../assets/category_images/";

    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $imageName = time() . '_' . basename($image);
    $imagePath = $upload_dir . $imageName;

    if (move_uploaded_file($tmp, $imagePath)) {
        mysqli_autocommit($conn, FALSE);

        $sql_executed = false;
        $success_msg = "";
        $error_msg = ""; // New variable to store error messages before rollback/redirect

        if ($categoryType == 'Home') {
            $sql_insert = "INSERT INTO category (CategoryName, CategoryPrice, CategoryType, image_filename)
                            VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql_insert);
            $stmt->bind_param("sdss", $name, $price, $categoryType, $imageName);

            if ($stmt->execute()) {
                $sql_executed = true;
                $success_msg = "Category uploaded successfully!";
            } else {
                $error_msg = "Database error (Category): " . $stmt->error;
            }
            $stmt->close();
        } else {
            $get_category_id_sql = "SELECT category_id FROM category WHERE CategoryName = ? LIMIT 1";
            $stmt_get_cat = $conn->prepare($get_category_id_sql);
            $stmt_get_cat->bind_param("s", $categoryType);
            $stmt_get_cat->execute();
            $result_cat_id = $stmt_get_cat->get_result();
            $category_row = $result_cat_id->fetch_assoc();
            $stmt_get_cat->close();

            if ($category_row) {
                $linked_category_id = $category_row['category_id'];
                $customer_id = 0;

                $sql_insert = "INSERT INTO product (customer_id, ProductName, Description, Price, Image, Size, category_id)
                                VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param("issdssi", $customer_id, $name, $description, $price, $imageName, $size, $linked_category_id);

                if ($stmt->execute()) {
                    $sql_executed = true;
                    $success_msg = "Product uploaded successfully!";
                } else {
                    $error_msg = "Database error (Product): " . $stmt->error;
                }
                $stmt->close();
            } else {
                $error_msg = "Error: Selected category type for product does not exist in categories table. Please ensure 'Formal', 'Party', 'Wedding' categories are set up in the 'category' table.";
            }
        }

        // Commit or Rollback transaction and redirect
        if ($sql_executed) {
            mysqli_commit($conn);
            header("Location: dashboard.php?success=1&msg=" . urlencode($success_msg));
            exit();
        } else {
            mysqli_rollback($conn);
            // Redirect with error message
            header("Location: dashboard.php?success=0&msg=" . urlencode($error_msg));
            exit();
        }
        mysqli_autocommit($conn, TRUE);
    } else {
        // Redirect for image upload failure
        header("Location: dashboard.php?success=0&msg=" . urlencode("Image upload failed."));
        exit();
    }
}

// --- Fetch data for displaying Uploaded Categories and Products ---
$categoriesForDisplay = [];
$productsForDisplay = [];

$query_home_cats = "SELECT * FROM category WHERE CategoryType = 'Home' ORDER BY category_id DESC";
$result_home_cats = mysqli_query($conn, $query_home_cats);
if ($result_home_cats) {
    while ($row = mysqli_fetch_assoc($result_home_cats)) {
        $categoriesForDisplay['Home'][] = $row;
    }
}

$query_products = "
    SELECT
        p.product_id,
        p.ProductName,
        p.Price,
        p.Image,
        p.Description,
        p.Size,
        c.CategoryName as ProductCategoryName,
        c.CategoryType as ProductCategoryType
    FROM product p
    JOIN category c ON p.category_id = c.category_id
    WHERE c.CategoryName IN ('Formal', 'Party', 'Wedding')
    ORDER BY c.CategoryName, p.product_id DESC";

$result_products = mysqli_query($conn, $query_products);

if ($result_products) {
    while ($row = mysqli_fetch_assoc($result_products)) {
        $productsForDisplay[$row['ProductCategoryName']][] = $row;
    }
}

$displayOrder = ['Home', 'Formal', 'Party', 'Wedding'];


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 70px; /* Gives space for the fixed navbar */
        }
    </style>
</head>
<body>
    <?php include 'includes/admin_navbar.php'; ?>
    <div class="container mt-5">
        <?php
        // Unified alert display for both success and error messages
        if (isset($_GET['success'])) {
            $alert_class = ($_GET['success'] == 1) ? 'alert-success' : 'alert-danger';
            // Determine if it's an error message for JavaScript
            $is_error = ($_GET['success'] == 0) ? 'true' : 'false';
            $alert_message = htmlspecialchars($_GET['msg'] ?? 'Operation completed.');
            echo "<div class='alert {$alert_class} mt-3' id='responseMsg' data-is-error='{$is_error}'>{$alert_message}</div>";
        }
        ?>

        <h1>Welcome to the MSGM Admin Dashboard</h1>
        <p>Use the navigation bar to manage the site.</p>

        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Upload Category / Product</h5>
            </div>
            <div class="card-body">
                <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Name (Category or Product)</label>
                        <input type="text" name="name" class="form-control" required />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" name="price" step="0.01" class="form-control" required />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Size (e.g., S, M, L, XL)</label>
                        <input type="text" name="size" class="form-control" />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Select Category Type</label>
                        <select name="type" class="form-select" required>
                            <option value="Home" selected>Home (For Category Page)</option>
                            <option value="Formal">Formal (For Products)</option>
                            <option value="Wedding">Wedding (For Products)</option>
                            <option value="Party">Party (For Products)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*" required />
                    </div>

                    <button type="submit" name="submit" class="btn btn-success">Upload</button>
                </form>
            </div>
        </div>

        <?php
        include('uploaded_items_section.php');
        ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle response message visibility
        const responseMsg = document.getElementById('responseMsg');
        if (responseMsg) {
            // Check if it's an error message
            const isError = responseMsg.getAttribute('data-is-error') === 'true';

            // If it's a success message, hide after 3 seconds
            // If it's an error message, it will remain visible until page refresh/navigation
            if (!isError) {
                setTimeout(() => {
                    responseMsg.style.display = 'none';
                }, 3000);
            } else {
                // For error messages, clear the URL parameters on page load
                // This makes the error disappear if the page is refreshed
                // without a new form submission
                if (history.replaceState) {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('success');
                    url.searchParams.delete('msg');
                    history.replaceState(null, '', url.toString());
                }
            }
        }
    </script>
</body>

</html>