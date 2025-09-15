<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit();
}
include("../includes/db.php");

$message = "";
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid category ID.");
}

// Fetch existing data for the category
$sql = "SELECT * FROM category WHERE category_id = $id";
$res = mysqli_query($conn, $sql);
if (!$res || mysqli_num_rows($res) == 0) {
    die("Category not found.");
}
$category = mysqli_fetch_assoc($res);

if (isset($_POST['update'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $categoryType = mysqli_real_escape_string($conn, $_POST['type']);

    // New fields for Description and Size (Note: These columns may not exist in your 'category' table)
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? ''); // Fetch description
    $size = mysqli_real_escape_string($conn, $_POST['size'] ?? '');             // Fetch size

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
        $message = "<div class='alert alert-danger'>Invalid combination of category name and type.</div>";
    } else {
        $updateImage = false;
        $imageName = $category['image_filename']; // current image

        if (!empty($_FILES['image']['name'])) {
            $image = $_FILES['image']['name'];
            $tmp = $_FILES['image']['tmp_name'];
            $upload_dir = "../assets/category_images/";

            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $imageName = time() . '_' . basename($image);
            $imagePath = $upload_dir . $imageName;

            if (move_uploaded_file($tmp, $imagePath)) {
                // Delete old image if exists
                $oldImagePath = $upload_dir . $category['image_filename'];
                if (file_exists($oldImagePath)) {
                    unlink($oldImagePath);
                }
                $updateImage = true;
            } else {
                $message = "<div class='alert alert-danger'>Image upload failed.</div>";
            }
        }

        if ($message == "") {
            // Build the SQL UPDATE query for the 'category' table
            $sqlUpdate = "UPDATE category SET CategoryName = '$name', CategoryPrice = '$price', CategoryType = '$categoryType'";

            if ($updateImage) {
                $sqlUpdate .= ", image_filename = '$imageName'";
            }

            $sqlUpdate .= " WHERE category_id = $id";

            if (mysqli_query($conn, $sqlUpdate)) {
                header("Location: dashboard.php?success=1&msg=" . urlencode("Category updated successfully!"));
                exit();
            } else {
                $message = "<div class='alert alert-danger'>Update failed: " . mysqli_error($conn) . "</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Category</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body>
    <div class="container mt-5">
        <h2>Edit Category</h2>
        <a href="dashboard.php" class="btn btn-secondary mb-3">Back to Dashboard</a>

        <?php echo $message; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Category Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($category['CategoryName']); ?>" required />
            </div>

            <div class="mb-3">
                <label class="form-label">Category Price</label>
                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($category['CategoryPrice']); ?>" required />
            </div>

            <!-- New Description field -->
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"><?php
                    echo htmlspecialchars($category['Description'] ?? '');
                ?></textarea>
                <small class="text-muted">This field is for product-specific details. If you want to save this for categories, you need to add a 'Description' column to your 'category' table.</small>
            </div>

            <!-- New Size field -->
            <div class="mb-3">
                <label class="form-label">Size (e.g., S, M, L, XL)</label>
                <input type="text" name="size" class="form-control" value="<?php
                    echo htmlspecialchars($category['Size'] ?? '');
                ?>" />
                <small class="text-muted">This field is for product-specific details. If you want to save this for categories, you need to add a 'Size' column to your 'category' table.</small>
            </div>

            <div class="mb-3">
                <label class="form-label">Category Type</label>
                <select name="type" class="form-select" required>
                    <?php
                    $types = ['Home', 'Formal', 'Party', 'Wedding'];
                    foreach ($types as $type) {
                        $selected = ($category['CategoryType'] == $type) ? "selected" : "";
                        echo "<option value=\"$type\" $selected>$type</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Current Image</label><br />
                <img src="../assets/category_images/<?php echo htmlspecialchars($category['image_filename']); ?>" alt="Current Image" width="150" height="150" class="mb-2 border rounded" />
            </div>

            <div class="mb-3">
                <label class="form-label">Upload New Image (optional)</label>
                <input type="file" name="image" class="form-control" accept="image/*" />
                <small class="text-muted">Leave empty to keep existing image.</small>
            </div>

            <button type="submit" name="update" class="btn btn-primary">Update Category</button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
