<?php
require 'config.php';

// Security: Only providers can perform this action.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}
$provider_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dispute_id'], $_POST['status'])) {
    $dispute_id = intval($_POST['dispute_id']);
    $new_status = $_POST['status'];

    if ($new_status === 'resolved') {
        // Secure UPDATE: Joins with other tables to ensure the provider
        // can only update reports related to THEIR OWN equipment.
        $sql = "UPDATE disputes d
                JOIN bookings b ON d.booking_id = b.booking_id
                JOIN equipment e ON b.equipment_id = e.equipment_id
                SET d.status = ?
                WHERE d.dispute_id = ? AND e.provider_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $new_status, $dispute_id, $provider_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Report status updated to Resolved.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Failed to update report status or permission denied.'];
        }
    } else {
        $_SESSION['flash_message'] = ['type' => 'warning', 'message' => 'Invalid status.'];
    }
    header("Location: provider_reports.php");
    exit();
}
?>