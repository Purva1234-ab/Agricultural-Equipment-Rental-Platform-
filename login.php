<?php
require 'config.php'; // This also calls session_start()

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role_from_form = trim($_POST['role']); // <-- 1. Get the role from the form

    // Basic validation
    if (empty($username) || empty($password) || empty($role_from_form)) {
        header("Location: login.html?error=empty");
        exit();
    }

    // <-- 2. Update the SQL query to check for both username AND role
    $stmt = $conn->prepare("SELECT user_id, fullname, password, role FROM users WHERE username = ? AND role = ?");
    
    // <-- 3. Bind both the username and the role from the form
    $stmt->bind_param("ss", $username, $role_from_form);
    
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            // Login successful
            session_regenerate_id(true); // Security measure
            
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $user['role'];

            // Redirect based on role
            if ($user['role'] === 'farmer') {
                header("Location: farmer_dashboard.php");
            } elseif ($user['role'] === 'provider') {
                header("Location: provider_dashboard.php");
            } else {
                // Fallback for other roles like admin
                header("Location: index.html");
            }
            exit();
        }
    }

    // If we reach this point, it means either the user wasn't found OR the password was wrong.
    // We send a generic error for security.
    header("Location: login.html?error=invalid");
    exit();

} else {
    // If not a POST request, just redirect to the login page.
    header("Location: login.html");
    exit();
}
?>