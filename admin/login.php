<?php
session_start();
include '../includes/db.php';

$error = "";
$main_admin_email = 'bc230202091san@vu.edu.pk'; // Set main admin email here

// If form is submitted
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $submitted_password = $_POST['password'];

    // Check if someone is already logged in
    if (isset($_SESSION['admin_id'])) {
        // Check if new login is main admin
        if ($email !== $main_admin_email) {
            $error = "Another admin (<strong>{$_SESSION['admin_email']}</strong>) is already logged in. Please logout first.";
        }
    }

    // Only continue if no error yet
    if (empty($error)) {
        $sql = "SELECT admin_id, Name, Email, Password FROM admin WHERE Email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($submitted_password, $admin['Password'])) {
                // If someone else was logged in and now main admin is trying → clear old session
                session_unset();
                session_destroy();
                session_start(); // Restart session

                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_email'] = $admin['Email'];
                $_SESSION['admin_name'] = $admin['Name'];

                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password!";
            }
        } else {
            $error = "Invalid email or password!";
        }

        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Login - MSGM Clothing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .back-btn {
            position: fixed;
            top: 20px;
            left: 10px;
            font-size: 1.2rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            color: #0d6efd;
            z-index: 1000;
        }
        .back-btn:hover {
            text-decoration: underline;
            color: #0a58ca;
        }
        .back-btn .arrow {
            font-weight: bold;
            margin-right: 0.4rem;
        }
        .header-wrapper {
            margin-bottom: 1.5rem;
            text-align: center;
            padding-top: 20px;
        }
        .header-wrapper h3 {
            margin: 0;
            font-weight: 600;
        }
        body {
            padding-top: 60px;
        }
        .admin-card {
            background: #fff;
            border: 1.5px solid #dee2e6;
            border-radius: 8px;
            padding: 30px 25px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-3 admin-card" style="max-width: 400px;">
    
    <a href="/ecommerce/index.php" class="back-btn">
        <span class="arrow">&#8592;</span> Back
    </a>

    <div class="header-wrapper">
        <h3>Admin Login</h3>
    </div>

    <?php if(!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <div class="mb-3">
            <label>Email address</label>
            <input type="email" name="email" class="form-control" required placeholder="Enter admin email">
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required placeholder="Enter password">
        </div>
        <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
    </form>

</div>

</body>
</html>
