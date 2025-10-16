<?php
require 'config.php';

// 1. --- AUTHENTICATION & AUTHORIZATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header("Location: login.html");
    exit();
}

$farmer_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// 2. --- FORM SUBMISSION HANDLING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- A. HANDLE PROFILE DETAILS UPDATE ---
    if (isset($_POST['update_profile'])) {
        $fullname = trim($_POST['fullname']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);

        // Basic validation
        if (!empty($fullname)) {
            $stmt = $conn->prepare("UPDATE users SET fullname = ?, phone = ?, address = ? WHERE user_id = ?");
            $stmt->bind_param("sssi", $fullname, $phone, $address, $farmer_id);
            if ($stmt->execute()) {
                // Update session variable if it exists
                $_SESSION['fullname'] = $fullname;
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Profile updated successfully!'];
            } else {
                $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Error updating profile.'];
            }
            $stmt->close();
        } else {
            $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Full name cannot be empty.'];
        }
        header("Location: farmer_profile.php");
        exit();
    }

    // --- B. HANDLE PASSWORD CHANGE ---
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Fetch current hashed password
        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $farmer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $hashed_password = $user['password'];
        $stmt->close();

        // Verify current password, and check if new passwords match
        if (password_verify($current_password, $hashed_password)) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 8) {
                    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                    $stmt->bind_param("si", $new_hashed_password, $farmer_id);
                    if ($stmt->execute()) {
                        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Password changed successfully!'];
                    } else {
                        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Error changing password.'];
                    }
                    $stmt->close();
                } else {
                     $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'New password must be at least 8 characters long.'];
                }
            } else {
                $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'New passwords do not match.'];
            }
        } else {
            $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Incorrect current password.'];
        }
        header("Location: farmer_profile.php");
        exit();
    }
}

// 3. --- FETCH FARMER DETAILS FOR DISPLAY ---
$stmt = $conn->prepare("SELECT fullname, email, phone, address, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $farmer_id);
$stmt->execute();
$result = $stmt->get_result();
$farmer = $result->fetch_assoc();
if (!$farmer) {
    // Handle case where farmer data is not found
    echo "Error: User data not found.";
    exit();
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>My Profile - AgriRent</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body { font-family: 'Poppins', sans-serif; background-color: #f3f8f3; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: white; text-decoration: none; display: block; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; transition: background 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: rgba(255, 255, 255, 0.15); }
    .main-content { margin-left: 250px; }
    .header { background-color: white; padding: 15px 25px; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: space-between; }
    .logo { font-weight: bold; font-size: 20px; color: #2d6a4f; }
    .profile-card { background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .nav-tabs .nav-link { color: #495057; }
    .nav-tabs .nav-link.active { color: #2d6a4f; border-color: #dee2e6 #dee2e6 #fff; border-bottom: 3px solid #2d6a4f; }
  </style>
</head>
<body>

  <div class="sidebar">
    <h4 class="text-center mb-4">🌾 AgriRent</h4>
    <a href="farmer_dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="farmer_profile.php" class="active"><i class="bi bi-person-fill me-2"></i>My Profile</a>
    <a href="farmer_booking.php"><i class="bi bi-calendar-check-fill me-2"></i>My Bookings</a>
  </div>

  <div class="main-content">
    <div class="header">
      <div class="logo">My Profile</div>
      <div>
        <a href="logout.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
      </div>
    </div>

    <div class="container-fluid p-4">
      
      <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_message']['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
      <?php endif; ?>

      <div class="profile-card">
        <div class="card-header bg-transparent border-bottom-0">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#profile">Profile Details</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#password">Change Password</a>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="profile">
                    <h5 class="card-title mb-4">Edit Your Information</h5>
                    <form method="POST" action="farmer_profile.php">
                        <div class="mb-3">
                            <label for="fullname" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="fullname" name="fullname" value="<?php echo htmlspecialchars($farmer['fullname']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($farmer['email']); ?>" readonly disabled>
                            <div class="form-text">Your email address cannot be changed.</div>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($farmer['phone'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($farmer['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Member Since</label>
                            <p class="form-control-plaintext"><?php echo date("F d, Y", strtotime($farmer['created_at'])); ?></p>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-success">Save Changes</button>
                    </form>
                </div>

                <div class="tab-pane fade" id="password">
                    <h5 class="card-title mb-4">Change Your Password</h5>
                    <form method="POST" action="farmer_profile.php">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-success">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>