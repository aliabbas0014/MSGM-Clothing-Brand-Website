<?php
// Start the session at the very beginning of the file if not already started.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define the base URL for your project.
$base_url = '/ecommerce/';

// Include database connection for fetching notification count
// Adjust path if db.php is not directly in ecommerce/includes
include_once(__DIR__ . '/db.php');

$unread_customer_notifications_count = 0;
if (isset($_SESSION['customer_id']) && isset($conn) && is_object($conn) && get_class($conn) == 'mysqli' && $conn->ping()) {
    $customer_id = $_SESSION['customer_id'];
    // Prepare a statement to safely count unread notifications for the specific customer.
    $query_unread_customer = "SELECT COUNT(*) AS unread_count FROM notifications_customer WHERE customer_id = ? AND status = 'unread'";
    $stmt_unread_customer = $conn->prepare($query_unread_customer);
    if ($stmt_unread_customer) {
        $stmt_unread_customer->bind_param("i", $customer_id); // 'i' for integer, binding customer_id
        $stmt_unread_customer->execute();
        $result_unread_customer = $stmt_unread_customer->get_result();
        $row_unread_customer = $result_unread_customer->fetch_assoc();
        $unread_customer_notifications_count = $row_unread_customer['unread_count'];
        $stmt_unread_customer->close();
    } else {
        error_log("Failed to prepare statement for customer unread notifications: " . $conn->error);
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>MSGM Clothing Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <style>
    @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&display=swap');

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background-color: #f8f9fa;
        padding-top: 112px;
    }

    .logo-navbar {
        background-color: white;
        padding: 0.5rem 1rem;
        position: fixed;
        width: 100%;
        left: 0;
        z-index: 1030;
        top: 0;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .logo-navbar .navbar-brand {
        font-weight: bold;
        font-size: 1.5rem;
        color: black;
        flex-shrink: 0;
    }

    .menu-navbar {
        background-color: gray;
        position: fixed;
        width: 100%;
        left: 0;
        z-index: 1020;
        top: 56px;
    }

    .menu-navbar .nav-link {
        color: white;
        font-size: 1.05rem;
        padding: 8px 16px;
        border-radius: 8px;
        transition: color 0.3s ease;
        background-color: transparent !important;
    }

    .menu-navbar .nav-link:hover {
        color:rgb(223, 223, 223); /* Light pinkish text on hover */
    }


    .search-bar {
        flex-grow: 1;
        max-width: 400px;
        margin-left: 1rem !important;
        margin-right: 1rem !important;
    }

    .search-bar input {
        border-radius: 0;
        height: 38px;
        border-right: none;
    }

    .search-bar button {
        border-radius: 0;
        height: 38px;
        border-left: none;
    }

    .icon-links {
        flex-shrink: 0;
    }

    .icon-links a {
        font-weight: 500;
        color: black;
        text-decoration: none;
        position: relative;
        padding: .5rem .75rem;
    }
    
    .icon-links .profile-link {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .toast-container {
        position: fixed;
        top: 70px;
        right: 20px;
        z-index: 1050;
    }

    .small-badge {
        padding: .2em .5em;
        font-size: 0.75em;
        vertical-align: super;
        line-height: 1;
        position: absolute;
        top: -5px;
        right: -10px;
    }

    @media (max-width: 991.98px) {
        .logo-navbar .container-fluid {
            flex-wrap: wrap;
            justify-content: center !important;
        }

        .search-bar {
            width: 100% !important;
            max-width: none;
            margin-top: 0.5rem;
        }

        .icon-links {
            width: 100%;
            justify-content: center;
            margin-top: 0.5rem;
        }

        .icon-links a {
            margin: 0 .5rem;
        }
    }
</style>

</head>

<body>

    <nav class="navbar logo-navbar">
        <div class="container-fluid d-flex align-items-center justify-content-between">

            <a class="navbar-brand" href="<?php echo $base_url; ?>index.php">MSGM Clothing</a>

            <form class="d-flex search-bar" role="search" action="<?php echo $base_url; ?>customer/search.php" method="GET">
                <input class="form-control" type="search" placeholder="Search Formal, Party, Wedding" aria-label="Search" name="query">
                <button class="btn btn-outline-dark" type="submit" data-bs-toggle="tooltip" title="Search">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <div class="icon-links d-flex align-items-center">
    <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true): ?>
        <!-- Profile Link -->
        <a class="nav-link px-2 ms-3 profile-link" href="<?php echo $base_url; ?>customer/my_profile.php">
            <i class="fas fa-user-circle fa-lg"></i>
            <span><?php echo htmlspecialchars($_SESSION['customer_name']); ?></span>
        </a>

        <!-- Cart  -->
        <a class="nav-link px-2" href="<?php echo $base_url; ?>customer/cart.php">
            Cart
        </a>

        <!-- Notifications -->
        <a class="nav-link px-2 " href="<?php echo $base_url; ?>customer/customer_notifications.php" data-bs-toggle="tooltip" title="Notifications">
            <i class="fas fa-bell"></i>
            <?php if ($unread_customer_notifications_count > 0): ?>
                <span class="badge bg-danger rounded-pill small-badge"><?php echo $unread_customer_notifications_count; ?></span>
            <?php endif; ?>
        </a>

        <!-- Logout -->
        <a class="nav-link px-2" href="<?php echo $base_url; ?>customer/logout.php">
            Logout
        </a>
    <?php else: ?>
        <a class="nav-link px-2" href="<?php echo $base_url; ?>customer/signup.php">
            Sign Up
        </a>
        <a class="nav-link px-2" href="<?php echo $base_url; ?>customer/login.php">
            Login
        </a>
        <a class="nav-link px-2" href="<?php echo $base_url; ?>customer/cart.php">
            Cart
        </a>
    <?php endif; ?>
</div>

        </div>
    </nav>

   <nav class="navbar navbar-expand-lg menu-navbar">
    <div class="container">
        <ul class="navbar-nav mx-auto">
            <li class="nav-item mx-2"><a class="nav-link" href="<?php echo $base_url; ?>customer/formal.php">Formal</a></li>
            <li class="nav-item mx-2"><a class="nav-link" href="<?php echo $base_url; ?>customer/party.php">Party</a></li>
            <li class="nav-item mx-2"><a class="nav-link" href="<?php echo $base_url; ?>customer/wedding.php">Wedding</a></li>
            <li class="nav-item mx-2 "><a class="nav-link" href="<?php echo $base_url; ?>customer/size_guide.php">Size Guide</a></li>
        </ul>
    </div>
</nav>

    <div class="toast-container">
        <?php
        if (isset($_SESSION['alert_message'])) {
            $alert_message = htmlspecialchars($_SESSION['alert_message']);
            $alert_type = htmlspecialchars($_SESSION['alert_type'] ?? 'info'); // Default to info

            // Determine toast header color
            $toast_header_bg = '';
            $toast_text_color = '';
            switch ($alert_type) {
                case 'success':
                    $toast_header_bg = 'bg-success';
                    $toast_text_color = 'text-white';
                    break;
                case 'danger':
                    $toast_header_bg = 'bg-danger';
                    $toast_text_color = 'text-white';
                    break;
                case 'warning':
                    $toast_header_bg = 'bg-warning';
                    $toast_text_color = 'text-dark'; // Warnings often look better with dark text
                    break;
                case 'info':
                default:
                    $toast_header_bg = 'bg-info';
                    $toast_text_color = 'text-white';
                    break;
            }
        ?>
            <div class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true" id="liveToast">
                <div class="toast-header <?php echo $toast_header_bg; ?> <?php echo $toast_text_color; ?>">
                    <strong class="me-auto">Notification</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body bg-light text-dark">
                    <?php echo $alert_message; ?>
                </div>
            </div>
        <?php
            // Clear the session message after displaying
            unset($_SESSION['alert_message']);
            unset($_SESSION['alert_type']);
        }
        ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        const tooltipList = [...tooltipTriggerList].map(el =>
            new bootstrap.Tooltip(el, {
                delay: {
                    "show": 100,
                    "hide": 100
                },
                placement: 'bottom'
            })
        );

        // Show the toast if it exists
        document.addEventListener('DOMContentLoaded', function() {
            var toastEl = document.getElementById('liveToast');
            if (toastEl) {
                var toast = new bootstrap.Toast(toastEl, {
                    autohide: true,
                    delay: 5000 // Toast disappears after 5 seconds
                });
                toast.show();
            }
        });
    </script>
</body>
</html>
