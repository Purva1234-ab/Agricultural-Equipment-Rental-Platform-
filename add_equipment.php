<?php
require 'config.php';;

// Check if provider is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$provider_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = $_POST['equipment_name'];
    $category    = $_POST['category'];
    $description = $_POST['description'];
    $price       = $_POST['price_per_day'];
    $location    = $_POST['location'];

    // Handle image upload
    $image_path = null;
    if (!empty($_FILES['image']['name'])) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_name = time() . "_" . basename($_FILES["image"]["name"]);
        $image_path = $target_dir . $image_name;
        move_uploaded_file($_FILES["image"]["tmp_name"], $image_path);
    }

    $stmt = $conn->prepare("INSERT INTO equipment (title, category, description, price, provider_id, available, location, image) VALUES (?, ?, ?, ?, ?, 1, ?, ?)");
    $stmt->bind_param("sssisss", $title, $category, $description, $price, $provider_id, $location, $image_path);

    if ($stmt->execute()) {
        // Redirect with success parameter
        header("Location: provider_dashboard.php?success=1");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
