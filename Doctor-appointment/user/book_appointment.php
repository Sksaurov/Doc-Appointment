<?php
require '../middleware.php';
authCheck('user');
require '../config/db.php';

$user_id   = $_SESSION['user']['id'];
$doctor_id = 1; // fixed doctor for now

/* =====================================================
   GET PATIENT MEDICAL CATEGORY (CORRECT COLUMN)
   ===================================================== */
$stmt = $conn->prepare("SELECT category FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$userRow = $result->fetch_assoc();

$patient_category = strtolower($userRow['category'] ?? 'general');

/* =====================================================
   DEFINE ALLOWED CATEGORIES
   ===================================================== */
$allowed_categories = ['general'];

if ($patient_category === 'cardiology') {
    $allowed_categories[] = 'cardiology';
} elseif ($patient_category === 'medicine') {
    $allowed_categories[] = 'medicine';
}

/* =====================================================
   FETCH AVAILABILITY
   ✅ ONLY WHEN TIME HAS ARRIVED
   ===================================================== */
$sql = "
    SELECT 
        a.id,
        a.available_date,
        a.time,                    -- ✅ ADDED
        a.slots,
        a.category,
        (
            a.slots - IFNULL(
                (SELECT COUNT(*) 
                 FROM bookings b 
                 WHERE b.doctor_id = a.doctor_id 
                   AND b.booking_date = a.available_date),
            0)
        ) AS remaining
    FROM availability a
    WHERE a.doctor_id = ?
      AND TIMESTAMP(a.available_date, a.time) <= NOW()   -- ✅ CORE IDEA
    ORDER BY a.available_date ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$res = $stmt->get_result();

$available_options = [];

while ($row = $res->fetch_assoc()) {
    if ($row['remaining'] > 0 && in_array($row['category'], $allowed_categories)) {
        $available_options[] = $row;
    }
}

/* =====================================================
   HANDLE BOOKING
   ✅ PATIENT DOES NOT SELECT TIME
   ===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_date'])) {

    $booking_date = $_POST['booking_date'];

    // 🔹 Get doctor time for this date
    $stmt = $conn->prepare(
        "SELECT time, category FROM availability 
         WHERE doctor_id = ? AND available_date = ?"
    );
    $stmt->bind_param("is", $doctor_id, $booking_date);
    $stmt->execute();
    $availability = $stmt->get_result()->fetch_assoc();

    if (!$availability) {
        $error = "Invalid appointment date.";
    } else {

        // 🔹 FINAL TIME CHECK (server-side safety)
        $appointment_datetime = strtotime($booking_date . ' ' . $availability['time']);
        if (time() < $appointment_datetime) {
            $error = "Appointment not available yet.";
        }
        elseif (!in_array($availability['category'], $allowed_categories)) {
            $error = "You are not allowed to book this category.";
        }
        else {

            // Prevent duplicate booking
            $stmt = $conn->prepare(
                "SELECT id FROM bookings WHERE user_id = ? AND booking_date = ?"
            );
            $stmt->bind_param("is", $user_id, $booking_date);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                $error = "You already have an appointment on this date.";
            } else {

                // ✅ Insert booking (TIME AUTO USED)
                $stmt = $conn->prepare(
                    "INSERT INTO bookings 
                    (user_id, doctor_id, booking_date, booking_time, patient_role)
                    VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    "iisss",
                    $user_id,
                    $doctor_id,
                    $booking_date,
                    $availability['time'],   // ✅ AUTO TIME
                    $patient_category
                );

                if ($stmt->execute()) {
                    $success = "Appointment booked successfully!";
                } else {
                    $error = "Failed to book appointment.";
                }
            }
        }
    }
}
?>













<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Book Appointment</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- DESIGN UNCHANGED -->
<style>
body{
    margin:0;
    padding:0;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background: linear-gradient(135deg,#4e73df,#1cc88a,#9333ea);
    font-family: 'Poppins', sans-serif;
}
.card-booking{
    background: rgba(255,255,255,0.12);
    backdrop-filter: blur(20px);
    border-radius:20px;
    padding:40px 30px;
    width:100%;
    max-width:480px;
    box-shadow:0 20px 40px rgba(0,0,0,0.35);
}
h3{
    font-weight:700;
    margin-bottom:30px;
    color:#fff;
    text-align:center;
}
.form-select{
    border-radius:12px;
    padding:12px;
}
.btn-gradient{
    background: linear-gradient(135deg,#ffdd00,#f59e0b);
    color:#1e3c72;
    font-weight:600;
    padding:12px 30px;
    border:none;
    border-radius:12px;
}
.btn-gradient:hover{
    background: linear-gradient(135deg,#f59e0b,#e6c200);
}
.alert{
    border-radius:12px;
}
</style>
</head>

<body>

<div class="card-booking">
    <h3>Book Your Appointment</h3>

    <?php if(isset($error)) : ?>
        <div class="alert alert-danger text-center"><?= $error ?></div>
    <?php endif; ?>

    <?php if(isset($success)) : ?>
        <div class="alert alert-success text-center"><?= $success ?></div>
    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-gradient w-100 mb-3">⬅ Back to Dashboard</a>

    <form method="POST">
        <select name="booking_date" class="form-select mb-3" required>
            <option value="">-- Select Available Date --</option>

            <?php if(!empty($available_options)): ?>
                <?php foreach($available_options as $opt): ?>
                    <option value="<?= $opt['available_date'] ?>">
                        <?= $opt['available_date'] ?>
                        (<?= ucfirst($opt['category']) ?>,
                        <?= $opt['remaining'] ?> slots left)
                    </option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="">No available dates</option>
            <?php endif; ?>
        </select>

        <button type="submit" class="btn btn-gradient w-100">Book Now</button>
    </form>
</div>

</body>
</html>