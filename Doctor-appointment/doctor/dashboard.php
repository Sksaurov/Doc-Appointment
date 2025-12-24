<?php
require '../middleware.php';
authCheck('doctor');
require '../config/db.php';

$doctor_id = $_SESSION['user']['id'];


/* ================= HANDLE AVAILABILITY ADD ================= */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['available_date'])) {

    $available_date = $_POST['available_date'];
    $time = $_POST['time']; // NEW
    $slots = intval($_POST['slots']);
    $category = strtolower($_POST['category']); // normalize

    // Prevent duplicate date + time + category
    $check = $conn->prepare(
        "SELECT id FROM availability 
         WHERE doctor_id=? AND available_date=? AND time=? AND category=?"
    );
    $check->bind_param("isss", $doctor_id, $available_date, $time, $category);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $error = "Availability already exists for this date, time & category.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO availability 
            (doctor_id, available_date, time, slots, category)
            VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param(
            "issis",
            $doctor_id,
            $available_date,
            $time,
            $slots,
            $category
        );
        $stmt->execute();

        $success = "Availability added successfully.";
    }
}

/* ================= ENABLE ERROR REPORTING ================= */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= HANDLE DELETE ================= */
if (isset($_GET['delete_availability_id'])) {
    $delete_id = (int) $_GET['delete_availability_id'];

    $stmt = $conn->prepare(
        "DELETE FROM availability 
         WHERE id = ? AND doctor_id = ?"
    );
    $stmt->bind_param("ii", $delete_id, $doctor_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        header("Location: dashboard.php?success=deleted");
        exit;
    } else {
        header("Location: dashboard.php?error=delete_failed");
        exit;
    }
}

/* ================= DASHBOARD STATS ================= */
$total_today = $conn->query(
    "SELECT COUNT(*) total 
     FROM bookings 
     WHERE doctor_id=$doctor_id AND booking_date>=CURDATE()"
)->fetch_assoc()['total'];

$checked_today = $conn->query(
    "SELECT COUNT(*) total 
     FROM bookings 
     WHERE doctor_id=$doctor_id 
     AND status='checked' 
     AND booking_date>=CURDATE()"
)->fetch_assoc()['total'];

$pending_today = $total_today - $checked_today;

/* ================= FETCH DATA ================= */
$availability = $conn->query(
    "SELECT * FROM availability 
     WHERE doctor_id=$doctor_id 
     ORDER BY available_date ASC"
);

$upcoming_bookings = $conn->query(
    "SELECT b.*, u.name patient_name, u.phone, u.role patient_category
     FROM bookings b
     JOIN users u ON b.user_id=u.id
     WHERE b.doctor_id=$doctor_id 
     AND b.booking_date>=CURDATE()
     ORDER BY b.booking_date ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Doctor Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
body{
    font-family:'Poppins', sans-serif;
    background: linear-gradient(135deg,#06b6d4,#3b82f6,#9333ea);
    min-height:100vh;
    padding:30px 0;
    color:#1e293b;
}

/* Header */
.header-container{
    display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;
}
.header-container h2{
    color:#fff;
    font-weight:700;
}
.header-container .btn-danger{
    font-weight:600;
}

/* Stats Cards */
.stats-card{
    border-radius:20px;
    padding:30px;
    text-align:center;
    color:#fff;
    box-shadow:0 15px 40px rgba(0,0,0,0.15);
    transition:.3s;
}
.stats-card:hover{
    transform:translateY(-6px);
    box-shadow:0 25px 60px rgba(0,0,0,0.25);
}
.stats-icon{
    font-size:28px;
    opacity:0.8;
    margin-bottom:8px;
}

/* Add Availability Card */
.card{
    border-radius:20px;
    box-shadow:0 15px 40px rgba(0,0,0,0.15);
    transition:.3s;
}
.card:hover{
    transform:translateY(-5px);
    box-shadow:0 25px 60px rgba(0,0,0,0.25);
}
.card-header{
    font-weight:600;
    background: linear-gradient(90deg,#1e3c72,#2a5298);
    color:#fff;
    font-size:1.1rem;
}

/* Tables */
.table thead{
    background: linear-gradient(135deg,#1e3c72,#2a5298);
    color:#fff;
}
.table tbody tr:hover{
    background: rgba(255,255,255,0.1);
    color:#fff;
}
.table td, .table th{
    vertical-align:middle;
}

/* Buttons */
.btn-primary{
    background: linear-gradient(90deg,#1e3c72,#2a5298);
    border:none;
    transition:.3s;
}
.btn-primary:hover{
    background: linear-gradient(90deg,#2a5298,#1e3c72);
    transform:translateY(-2px);
}
.btn-danger{
    transition:.3s;
}
.btn-danger:hover{
    transform:translateY(-2px);
}

/* Glass cards */
.glass-card{
    background: rgba(255,255,255,0.12);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius:20px;
    padding:25px;
    margin-bottom:30px;
    box-shadow:0 20px 50px rgba(0,0,0,0.2);
    transition:.3s;
}
.glass-card:hover{
    transform:translateY(-5px);
    box-shadow:0 30px 60px rgba(0,0,0,0.25);
}

/* Section Titles */
.section-title{
    font-weight:700;
    font-size:1.4rem;
    margin-bottom:20px;
    color:#fff;
}

/* Alerts */
.alert{
    border-radius:12px;
}
</style>
</head>
<body>
<div class="container">

    <!-- Header -->
    <div class="header-container">
        <h2>Welcome, Dr. <?= $_SESSION['user']['name'] ?></h2>
        <a href="../auth/logout.php" class="btn btn-danger">Logout</a>
    </div>

    <!-- Alerts -->
    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
    <?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

    <!-- Stats -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <a href="total_patients.php" class="text-decoration-none">
                <div class="stats-card bg-info" style="cursor:pointer;">
                    <div class="stats-icon">👥</div>
                    <h5>Total Patients</h5>
                    <h3><?= $total_today ?></h3>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <div class="stats-card bg-success">
                <div class="stats-icon">✅</div>
                <h5>Checked</h5>
                <h3><?= $checked_today ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stats-card bg-warning">
                <div class="stats-icon">⏳</div>
                <h5>Pending</h5>
                <h3><?= $pending_today ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stats-card bg-primary">
                <div class="stats-icon">📅</div>
                <h5>Today's Patients</h5>
                <a href="today_patients.php" class="btn btn-light btn-sm mt-2">View List</a>
            </div>
        </div>
    </div>

    <!-- Add Availability -->
    <div class="card mb-4">
        <div class="card-header">Add Availability</div>
        <div class="card-body">
            <form method="POST" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="date" name="available_date" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <input type="time" name="time" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <input type="number" name="slots" class="form-control" placeholder="Patient Slots" min="1" required>
                </div>
                <div class="col-md-4">
                     <select name="category" class="form-select" required>
                        <option value="">Select Category</option>
                        <option value="general">General</option>
                        <option value="cardiology">Cardiology</option>
                        <option value="medicine">Medicine</option>
                     </select>
                </div>
                <div class="col-md-2 mt-2">
                    <button class="btn btn-primary w-100">Add</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Availability -->
    <div class="glass-card">
    <h4 class="section-title">Your Availability</h4>

    <?php if($availability->num_rows > 0){ ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time</th> <!-- NEW -->
                    <th>Patient Slots</th>
                    <th>Category</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $availability->fetch_assoc()){ ?>
                <tr>
                    <td><?= htmlspecialchars($row['available_date']) ?></td>
                    <td><?= date("h:i A", strtotime($row['time'])) ?></td>

                    <td><?= htmlspecialchars($row['slots']) ?></td>
                    <td><?= ucfirst(htmlspecialchars($row['category'])) ?></td>
                    <td>
                        <a href="?delete_availability_id=<?= $row['id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Are you sure you want to delete this availability?');">
                           Delete
                        </a>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } else { ?>
        <p class="text-white">No availability added yet.</p>
    <?php } ?>
</div>


    <!-- Upcoming Patients -->
    <div class="glass-card">
        <h4 class="section-title">Upcoming Patients</h4>
        <?php if($upcoming_bookings->num_rows > 0){ ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient Name</th>
                        <th>Phone</th>
                        <th>Category</th>
                        <th>Booking Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
               <tbody>
<?php
$i = 1;
$today = date('Y-m-d');

while ($row = $upcoming_bookings->fetch_assoc()) {

    // Skip if status is not pending or date is not today
    if ($row['status'] !== 'pending' || $row['booking_date'] !== $today) {
        continue;
    }
?>
    <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($row['patient_name']) ?></td>
        <td><?= htmlspecialchars($row['phone']) ?></td>
        <td><?= ucfirst($row['patient_category']) ?></td>
        <td><?= $row['booking_date'] ?></td>
        <td>
            <span class="badge bg-info">
                <?= ucfirst($row['status']) ?>
            </span>
        </td>
    </tr>
<?php } ?>

<?php if ($i === 1) { ?>
    <tr>
        <td colspan="6" class="text-center text-muted">
            No pending bookings for today
        </td>
    </tr>
<?php } ?>
</tbody>

            </table>
        </div>
        <?php } else { ?>
            <p class="text-white">No upcoming patients.</p>
        <?php } ?>
    </div>

</div>
</body>
</html>
