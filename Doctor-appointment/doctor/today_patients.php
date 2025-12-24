<?php
require '../middleware.php';
authCheck('doctor');
require '../config/db.php';

$doctor_id = $_SESSION['user']['id'];

/* =====================================================
   PRINT FRIENDLY PAGE (WITH PATIENT ROLE ADDED)
   ===================================================== */
if (isset($_GET['print_today_patients'])) {

    $result = $conn->query("
        SELECT 
            u.name,
            u.email,
            u.phone,
            u.gender,
            u.age,
            u.blood_group,
            u.address,
            b.patient_role
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.doctor_id = $doctor_id
          AND b.booking_date = CURDATE()
    ");
    ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Today's Patient Report</title>

<style>
body{
    font-family: Arial, sans-serif;
    margin: 40px;
}
h2{
    text-align:center;
    margin-bottom:10px;
}
p{
    text-align:center;
    margin-bottom:30px;
}
table{
    width:100%;
    border-collapse:collapse;
    font-size:13px;
}
th,td{
    border:1px solid #000;
    padding:8px;
    text-align:left;
}
th{
    background:#f2f2f2;
}
@media print{
    button{display:none;}
}
</style>
</head>

<body onload="window.print()">

<h2>Today's Patient Details</h2>
<p>Date: <?= date('d M Y') ?></p>

<table>
<thead>
<tr>
    <th>Name</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Gender</th>
    <th>Age</th>
    <th>Blood Group</th>
    <th>Role</th>
    <th>Address</th>
</tr>
</thead>
<tbody>
<?php while($row = $result->fetch_assoc()){ ?>
<tr>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['email']) ?></td>
    <td><?= htmlspecialchars($row['phone']) ?></td>
    <td><?= htmlspecialchars($row['gender']) ?></td>
    <td><?= htmlspecialchars($row['age']) ?></td>
    <td><?= htmlspecialchars($row['blood_group']) ?></td>
    <td><?= htmlspecialchars($row['patient_role']) ?></td>
    <td><?= htmlspecialchars($row['address']) ?></td>
</tr>
<?php } ?>
</tbody>
</table>

<br>
<p style="text-align:right;">Doctor Signature: _____________________</p>

</body>
</html>
<?php
    exit;
}

/* =====================================================
   UPDATE PATIENT STATUS & PRESCRIPTION (UNCHANGED)
   ===================================================== */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['booking_id'])) {

    $booking_id = $_POST['booking_id'];
    $status = ($_POST['status'] ?? 'pending') === 'checked' ? 'checked' : 'pending';
    $patient_role = $_POST['patient_role'] ?? null;

    $prescription_file = null;
    if (!empty($_FILES['prescription']['name'])) {
        $ext = pathinfo($_FILES['prescription']['name'], PATHINFO_EXTENSION);
        $prescription_file = 'prescription_'.$booking_id.'_'.time().'.'.$ext;
        move_uploaded_file($_FILES['prescription']['tmp_name'], '../uploads/'.$prescription_file);
    }

    if ($prescription_file) {
        $stmt = $conn->prepare("
            UPDATE bookings 
            SET status=?, patient_role=?, prescription=? 
            WHERE id=? AND doctor_id=?
        ");
        $stmt->bind_param("sssii", $status, $patient_role, $prescription_file, $booking_id, $doctor_id);
    } else {
        $stmt = $conn->prepare("
            UPDATE bookings 
            SET status=?, patient_role=? 
            WHERE id=? AND doctor_id=?
        ");
        $stmt->bind_param("ssii", $status, $patient_role, $booking_id, $doctor_id);
    }
    $stmt->execute();

    $stmt2 = $conn->prepare("
        UPDATE users u
        JOIN bookings b ON b.user_id = u.id
        SET u.category=?
        WHERE b.id=? AND b.doctor_id=?
    ");
    $stmt2->bind_param("sii", $patient_role, $booking_id, $doctor_id);
    $stmt2->execute();

    $success = "Patient updated successfully!";
}

/* =====================================================
   FETCH TODAY'S PATIENTS (MAIN PAGE)
   ===================================================== */
$today_bookings = $conn->query("
    SELECT 
        b.*, 
        u.name AS patient_name,
        u.phone,
        u.email,
        u.gender,
        u.age,
        u.blood_group,
        u.address
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    WHERE b.doctor_id = $doctor_id
      AND b.booking_date = CURDATE()
    ORDER BY b.id ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Today's Patients</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- DESIGN PRESERVED -->
<style>
body{
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#06b6d4,#3b82f6,#9333ea);
    min-height:100vh;
    padding:70px 0;
    color:#fff;
}
.container{max-width:1200px;}
.glass-card{
    background:rgba(255,255,255,0.12);
    backdrop-filter:blur(20px);
    border-radius:20px;
    padding:25px;
    box-shadow:0 20px 50px rgba(0,0,0,0.2);
}
.table thead{
    background:linear-gradient(135deg,#1e3c72,#2a5298);
    color:#fff;
}
.table tbody tr:hover{background:rgba(255,255,255,0.1);}
.btn-primary{
    background:linear-gradient(90deg,#1e3c72,#2a5298);
    border:none;
}
.btn-prescription{
    background:#ffdd00;
    color:#1e3c72;
    font-weight:600;
    padding:5px 12px;
    border-radius:8px;
    font-size:.85rem;
}
.section-title{font-weight:700;font-size:1.4rem;margin-bottom:20px;}
.btn-back{
    position:fixed;
    top:20px;
    left:1070px;
    background:#1e3c72;
    color:#fff;
    padding:8px 20px;
    border-radius:8px;
    text-decoration:none;
}
</style>
</head>

<body>
<div class="container">

<a href="dashboard.php" class="btn-back">⬅ Back</a>

<div class="glass-card">
<h3 class="section-title">Today's Patients</h3>

<a href="?print_today_patients=1" target="_blank" class="btn btn-warning mb-3">
🖨 Print / Download Today’s Patient Data
</a>

<?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

<div class="table-responsive">
<table class="table table-hover align-middle">
<thead>
<tr>
<th>#</th>
<th>Name</th>
<th>Phone</th>
<th>Email</th>
<th>Gender</th>
<th>Age</th>
<th>Blood</th>
<th>Address</th>
<th>Status</th>
<th>Role</th>
<th>Prescription</th>
<th>Action</th>
</tr>
</thead>

<tbody>
<?php $i=1; while($row=$today_bookings->fetch_assoc()){ ?>
<tr>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="booking_id" value="<?= $row['id'] ?>">

<td><?= $i++ ?></td>
<td><?= htmlspecialchars($row['patient_name']) ?></td>
<td><?= htmlspecialchars($row['phone']) ?></td>
<td><?= htmlspecialchars($row['email']) ?></td>
<td><?= htmlspecialchars($row['gender']) ?></td>
<td><?= htmlspecialchars($row['age']) ?></td>
<td><?= htmlspecialchars($row['blood_group']) ?></td>
<td><?= htmlspecialchars($row['address']) ?></td>

<?php if($row['status']=='checked'){ ?>
<td><span class="badge bg-success">Checked</span></td>
<td><?= htmlspecialchars($row['patient_role']) ?></td>
<td>
<?php if($row['prescription']){ ?>
<a href="../uploads/<?= $row['prescription'] ?>" class="btn btn-prescription btn-sm" target="_blank">View</a>
<?php } else echo '-'; ?>
</td>
<td>Done</td>
<?php } else { ?>
<td>
<select name="status" class="form-select form-select-sm">
<option value="pending">Pending</option>
<option value="checked">Checked</option>
</select>
</td>
<td><input type="text" name="patient_role" class="form-control form-control-sm" required></td>
<td><input type="file" name="prescription" class="form-control form-control-sm"></td>
<td><button class="btn btn-primary btn-sm">Save</button></td>
<?php } ?>

</form>
</tr>
<?php } ?>
</tbody>
</table>
</div>

</div>
</div>
</body>
</html>
