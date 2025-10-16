<?php
require 'config.php';

// Ensure only logged-in farmers can book
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header("Location: login.html");
    exit();
}

$farmer_id = $_SESSION['user_id'];

// Check if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['equipment_id'])) {
    $equipment_id = intval($_POST['equipment_id']);

    // Get provider for the equipment
    $stmt = $conn->prepare("SELECT provider_id FROM equipment WHERE equipment_id = ? AND available = 1");
    $stmt->bind_param("i", $equipment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $equipment = $result->fetch_assoc();

    if ($equipment) {
        $provider_id = $equipment['provider_id'];

        // Insert booking request
        $stmt = $conn->prepare("INSERT INTO bookings (equipment_id, farmer_id, provider_id, status) VALUES (?, ?, ?, 'pending')");
        $stmt->bind_param("iii", $equipment_id, $farmer_id, $provider_id);

        if ($stmt->execute()) {
            // Booking success
            $_SESSION['message'] = "Booking request sent successfully!";
        } else {
            $_SESSION['message'] = "Error: Could not send booking request.";
        }
    } else {
        $_SESSION['message'] = "Invalid equipment or not available.";
    }

    header("Location: farmer_dashboard.php");
    exit();
} else {
    header("Location: farmer_dashboard.php");
    exit();
}
?>
