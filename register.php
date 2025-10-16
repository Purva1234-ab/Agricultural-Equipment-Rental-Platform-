<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    if ($password !== $confirmPassword) {
        die("Passwords do not match!");
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (fullname, username, email, phone, address, role, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $fullname, $username, $email, $phone, $address, $role, $hashedPassword);

    if ($stmt->execute()) {
        // Show success message with login button
        echo '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Registration Successful</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body class="d-flex justify-content-center align-items-center" style="height:100vh; background:#f3f8f3;">
            <div class="card p-5 text-center shadow">
                <h3>User Registered Successfully!</h3>
                <p>Click the button below to login.</p>
                <a href="login.html" class="btn btn-success mt-3">Login</a>
            </div>
        </body>
        </html>
        ';
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: registration.html");
    exit();
}
?>
