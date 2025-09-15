<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../includes/db.php';

$main_admin_email = 'bc230202091san@vu.edu.pk';
$current_admin_email = $_SESSION['admin_email'];
$is_main_admin = ($current_admin_email === $main_admin_email);

$message = "";

// Add Admin
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_admin']) && $is_main_admin) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("SELECT admin_id FROM admin WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Email already exists. Please use a different email.</div>";
    } else {
        $stmt->close();
        $stmt = $conn->prepare("INSERT INTO admin (Name, Email, Password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $password);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Admin added successfully.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error adding admin: " . $stmt->error . "</div>";
        }
    }
    $stmt->close();
}

// Delete Admin
if (isset($_GET['delete']) && $is_main_admin) {
    $delete_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM admin WHERE admin_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_admins.php");
    exit();
}

// Fetch Admins
$admins = [];
$result = $conn->query("SELECT admin_id, Name, Email FROM admin");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $admins[] = $row;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Admins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            padding-top: 70px; 
        }
    </style>
</head>
<body>
<?php include 'includes/admin_navbar.php'; ?>
<div class="container mt-5">
    <h2 class="mb-4 p-3 bg-light border rounded">Manage Admins</h2>

    <?php echo $message; ?>

    <?php if ($is_main_admin): ?>
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">Add New Admin</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name:</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email:</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password:</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" name="add_admin" class="btn btn-success">Add Admin</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <strong>Note:</strong> Only the main admin can add and delete other admins.
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-secondary text-white">Existing Admins</div>
        <div class="card-body">
            <?php if (!empty($admins)): ?>
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td><?= htmlspecialchars($admin['admin_id']) ?></td>
                                <td><?= htmlspecialchars($admin['Name']) ?></td>
                                <td><?= htmlspecialchars($admin['Email']) ?></td>
                                <td>
                                    <?php if ($admin['Email'] === $main_admin_email): ?>
                                        <span class="badge bg-primary text-white">Main Admin</span>
                                    <?php elseif ($is_main_admin): ?>
                                        <a href="manage_admins.php?delete=<?= $admin['admin_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this admin?')">Delete</a>
                                    <?php else: ?>
                                        <span class="text-muted">Restricted</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No admins found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>