<?php
require 'config.php';

// 1. --- SESSION & ROLE CHECK ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header("Location: login.html");
    exit();
}

$farmer_id = $_SESSION['user_id'];

// 2. --- VALIDATE & GET EQUIPMENT ID FROM URL ---
// Check if an ID is provided and is a valid number.
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: farmer_dashboard.php"); // Redirect if no valid ID
    exit();
}
$equipment_id = (int)$_GET['id'];


// 3. --- FETCH EQUIPMENT DETAILS FROM DATABASE ---
// This query joins with the 'users' table to get the provider's name.
$sql = "SELECT 
            e.*, 
            u.fullname AS provider_name,
            u.email AS provider_email,
            u.phone AS provider_phone
        FROM equipment e
        JOIN users u ON e.provider_id = u.user_id
        WHERE e.equipment_id = ? AND e.available = 1";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Database query preparation failed: " . $conn->error);
}

$stmt->bind_param("i", $equipment_id);
$stmt->execute();
$result = $stmt->get_result();
$equipment = $result->fetch_assoc();

// If no equipment is found with that ID, redirect back to the dashboard.
if (!$equipment) {
    $_SESSION['flash_message'] = ['type' => 'warning', 'message' => 'Equipment not found or is unavailable.'];
    header("Location: farmer_dashboard.php");
    exit();
}


// 4. --- CHECK BOOKING STATUS FOR THE CURRENT FARMER ---
// This determines whether to show "Book Now", "Pending", or "Booked".
$booking_status_sql = "SELECT status FROM bookings 
                       WHERE equipment_id = ? AND farmer_id = ? 
                       AND status IN ('pending', 'approved')
                       ORDER BY booking_date DESC LIMIT 1";
$stmt_status = $conn->prepare($booking_status_sql);
$stmt_status->bind_param("ii", $equipment_id, $farmer_id);
$stmt_status->execute();
$booking_status_result = $stmt_status->get_result()->fetch_assoc();
$bookingStatus = $booking_status_result['status'] ?? null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo htmlspecialchars($equipment['title']); ?> - AgriRent Details</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body { font-family: 'Poppins', sans-serif; background-color: #f3f8f3; }
    .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 250px; background: linear-gradient(180deg, #2d6a4f, #40916c); color: white; padding-top: 20px; }
    .sidebar a { color: white; text-decoration: none; display: block; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; transition: background 0.3s; }
    .sidebar a:hover, .sidebar a.active { background-color: rgba(255,255,255,0.15); }
    .main-content { margin-left: 250px; }
    .header { background-color: white; padding: 15px 25px; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: space-between; }
    .logo { font-weight: bold; font-size: 20px; color: #2d6a4f; }
    .equipment-image { width: 100%; max-height: 450px; object-fit: cover; border-radius: 15px; }
    .price-tag { font-size: 2rem; font-weight: 700; color: #2d6a4f; }
    .provider-card { background-color: #f8f9fa; border-left: 5px solid #40916c; }
  </style>
</head>
<body>
  
  <div class="sidebar">
    <h4 class="text-center mb-4">🌾 AgriRent</h4>
    <a href="farmer_dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a>
    <a href="farmer_profile.php"><i class="bi bi-person-fill me-2"></i>My Profile</a>
    <a href="farmer_booking.php"><i class="bi bi-calendar-check-fill me-2"></i>My Bookings</a>
  </div>

  <div class="main-content">
    <div class="header">
      <div class="logo">
        Equipment Details
      </div>
      <div>
        <a href="logout.php" onclick="return confirm('Do you really want to logout?');" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
        </a>
      </div>
    </div>

    <div class="container-fluid p-4">
        <div class="mb-3">
            <a href="farmer_dashboard.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <div class="card p-4 shadow-sm">
            <div class="row g-5">
                <div class="col-lg-6">
                    <img src="<?php echo htmlspecialchars($equipment['image'] ?: 'path/to/default.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($equipment['title']); ?>" 
                         class="equipment-image">
                </div>
                
                <div class="col-lg-6">
                    <h1 class="mb-3"><?php echo htmlspecialchars($equipment['title']); ?></h1>
                    
                    <p class="price-tag mb-3">
                        ₹<?php echo number_format($equipment['price'], 2); ?> / day
                    </p>
                    
                    <h5 class="mt-4">Description</h5>
                    <p class="text-muted">
                        <?php echo nl2br(htmlspecialchars($equipment['description'])); ?>
                    </p>

                    <div class="provider-card p-3 mt-4">
                        <h5>Provider Information</h5>
                        <p class="mb-1">
                            <strong>Name:</strong> <?php echo htmlspecialchars($equipment['provider_name']); ?>
                        </p>
                        <p class="mb-1">
                            <strong>Email:</strong> <?php echo htmlspecialchars($equipment['provider_email'] ?? 'Not available'); ?>
                        </p>
                         <p class="mb-0">
                            <strong>Phone:</strong> <?php echo htmlspecialchars($equipment['provider_phone'] ?? 'Not available'); ?>
                        </p>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <?php if ($bookingStatus === 'pending'): ?>
                          <button class="btn btn-lg btn-warning" disabled><i class="bi bi-clock-history me-2"></i>Pending Approval</button>
                        <?php elseif ($bookingStatus === 'approved'): ?>
                          <button class="btn btn-lg btn-secondary" disabled><i class="bi bi-check-circle-fill me-2"></i>Already Booked</button>
                        <?php else: ?>
                          <button class="btn btn-lg btn-success book-now-btn" 
                                  data-bs-toggle="modal" 
                                  data-bs-target="#bookingModal"
                                  data-equipment-id="<?php echo $equipment['equipment_id']; ?>"
                                  data-equipment-title="<?php echo htmlspecialchars($equipment['title']); ?>">
                            <i class="bi bi-calendar-plus me-2"></i>Book Now
                          </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>

  <div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="bookingModalLabel">Book: <span id="modalEquipmentTitle">Equipment</span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST" action="farmer_dashboard.php">
          <div class="modal-body">
            <input type="hidden" name="equipment_id" id="modalEquipmentId">
            <div class="mb-3">
              <label for="startDate" class="form-label">Start Date</label>
              <input type="date" class="form-control" id="startDate" name="start_date" required>
            </div>
            <div class="mb-3">
              <label for="endDate" class="form-label">End Date</label>
              <input type="date" class="form-control" id="endDate" name="end_date" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" name="book_now" class="btn btn-success">Submit Request</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const bookingModal = document.getElementById('bookingModal');
    if (bookingModal) {
      bookingModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        const equipmentId = button.getAttribute('data-equipment-id');
        const equipmentTitle = button.getAttribute('data-equipment-title');
        
        const modalTitle = bookingModal.querySelector('#modalEquipmentTitle');
        const modalInputId = bookingModal.querySelector('#modalEquipmentId');
        
        modalTitle.textContent = equipmentTitle;
        modalInputId.value = equipmentId;

        const today = new Date().toISOString().split('T')[0];
        document.getElementById('startDate').setAttribute('min', today);
        document.getElementById('endDate').setAttribute('min', today);
      });
    }
  </script>
</body>
</html>