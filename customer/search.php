<?php
// Start the session at the very beginning
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define the base URL for your project.
$base_url = '/ecommerce/';

// Check if a search query was provided
if (isset($_GET['query']) && !empty($_GET['query'])) {
    $searchQuery = strtolower(trim($_GET['query'])); // Convert to lowercase and trim whitespace

    // Define allowed categories and their corresponding file paths
    $allowedCategories = [
        'formal' => 'formal.php',
        'party' => 'party.php',
        'wedding' => 'wedding.php'
    ];

    foreach ($allowedCategories as $categoryName => $fileName) {
        if ($searchQuery === $categoryName) {
            // Redirect to the specific category page.
            header("Location: " . $base_url . "customer/{$fileName}");
            exit(); // CRUCIAL: Stop script execution immediately after redirect
        }
    }

    // Set a session message for the alert and redirect to a common page (e.g., index.php).
    $_SESSION['alert_message'] = 'You can only search for "Formal", "Party", or "Wedding" categories.';
    $_SESSION['alert_type'] = 'warning'; // For Bootstrap alert/toast styling

    // Redirect to the home page or the referring page if available.
    // Using index.php is generally safer as a fallback.
    $redirect_url = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : $base_url . 'index.php';
    header("Location: " . $redirect_url);
    exit();

} else {
    // If no query was provided (empty search or direct access to search.php without query).
    // Set a session message for the alert and redirect.
    $_SESSION['alert_message'] = 'Please enter a search term (e.g., Formal, Party, Wedding).';
    $_SESSION['alert_type'] = 'info'; // For Bootstrap alert/toast styling

    $redirect_url = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : $base_url . 'index.php';
    header("Location: " . $redirect_url);
    exit();
}

?>