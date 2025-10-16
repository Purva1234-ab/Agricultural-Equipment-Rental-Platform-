<?php
require 'config.php'; // This also starts the session

// 1. --- AUTHENTICATION & AUTHORIZATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$provider_id = $_SESSION['user_id'];

// 2. --- FORM SUBMISSION HANDLING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- A. HANDLE PROFILE DETAILS UPDATE ---
    if (isset($_POST['update_profile'])) {
        // MODIFIED: Only phone and address are now editable
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);

        // Fullname is no longer updated
        $stmt = $conn->prepare("UPDATE users SET phone = ?, address = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $phone, $address, $provider_id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Profile updated successfully!'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Error updating profile.'];
        }
        $stmt->close();
        
        header("Location: provider_profile.php");
        exit();
    }

    // --- B. HANDLE PASSWORD CHANGE (No change here) ---
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $provider_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $hashed_password = $user['password'];
        $stmt->close();

        if (password_verify($current_password, $hashed_password)) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 8) {
                    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                    $stmt->bind_param("si", $new_hashed_password, $provider_id);
                    if ($stmt->execute()) {
                        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Password changed successfully!'];
                    }
                } else {
                     $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'New password must be at least 8 characters long.'];
                }
            } else {
                $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'New passwords do not match.'];
            }
        } else {
            $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Incorrect current password.'];
        }
        header("Location: provider_profile.php");
        exit();
    }
}

// 3. --- FETCH PROVIDER DETAILS FOR DISPLAY ---
$stmt = $conn->prepare("SELECT fullname, username, email, phone, address, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$provider = $stmt->get_result()->fetch_assoc();
if (!$provider) {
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
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: rgba(255, 255, 255, 0.8); text-decoration: none; display: flex; align-items: center; padding: 12px 20px; border-radius: 8px; margin: 5px 10px; transition: background 0.3s, color 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: #fff; color: #2d6a4f; font-weight: 500; }
    .main-content { margin-left: 250px; }
    .header { background-color: white; padding: 15px 25px; border-bottom: 1px solid #e0e0e0; }
    .profile-card { background: white; border-radius: 15px; box-shadow: 0 4px 25px rgba(0,0,0,0.07); }
    .nav-tabs .nav-link { color: #495057; }
    .nav-tabs .nav-link.active { color: #2d6a4f; border-color: #dee2e6 #dee2e6 #fff; border-bottom: 3px solid #2d6a4f; }
  </style>
</head>
<body>

  <div class="sidebar">
    <h4 class="text-center mb-4 ps-2">🚜 AgriRent Provider</h4>
    <a href="provider_dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="provider_equipment.php"><i class="bi bi-tools me-2"></i>My Equipment</a>
    <a href="provider_bookings.php"><i class="bi bi-calendar-check-fill me-2"></i>All Bookings</a>
    <a href="provider_reports.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>My Reports</a>
    <a href="provider_profile.php" class="active"><i class="bi bi-person-fill me-2"></i>Profile</a>
    <hr class="text-white-50 mx-3">
    <a href="logout.php" onclick="return confirm('Do you really want to logout?');"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>

  <div class="main-content">
    <header class="header d-flex justify-content-between align-items-center">
        <h2 class="mb-0 h4">My Profile</h2>
    </header>

    <div class="p-4">
      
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
                    <h5 class="card-title mb-4">Your Information</h5>
                    <form method="POST" action="provider_profile.php">
                        <div class="mb-3">
                            <label for="fullname" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="fullname" name="fullname" value="<?php echo htmlspecialchars($provider['fullname']); ?>" readonly disabled>
                            <div class="form-text">Your name, username, and email cannot be changed for security reasons.</div>
                        </div>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($provider['username']); ?>" readonly disabled>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($provider['email']); ?>" readonly disabled>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number </label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($provider['phone'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address </label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($provider['address'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-success">Save Contact Info</button>
                    </form>
                </div>

                <div class="tab-pane fade" id="password">
                    <h5 class="card-title mb-4">Change Your Password</h5>
                    <form method="POST" action="provider_profile.php">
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