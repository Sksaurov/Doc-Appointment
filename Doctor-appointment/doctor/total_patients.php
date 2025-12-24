<?php
require '../middleware.php';
authCheck('doctor');
require '../config/db.php';

$doctor_id = $_SESSION['user']['id'];

$search_phone     = $_GET['phone'] ?? '';
$filter_category  = $_GET['category'] ?? '';

/* =========================
   BASE CONDITION (CURRENT MONTH)
   ========================= */
$where = "b.doctor_id = ?
          AND MONTH(b.booking_date) = MONTH(CURDATE())
          AND YEAR(b.booking_date) = YEAR(CURDATE())";

$params = [$doctor_id];
$types  = "i";

/* =========================
   PHONE SEARCH
   ========================= */
if (!empty($search_phone)) {
    $where .= " AND u.phone LIKE ?";
    $params[] = "%$search_phone%";
    $types .= "s";
}

/* =========================
   CATEGORY FILTER
   ========================= */
if (!empty($filter_category)) {
    $where .= " AND b.patient_role = ?";
    $params[] = $filter_category;
    $types .= "s";
}

/* =========================
   FETCH PATIENT LIST
   ========================= */
$sql = "
    SELECT b.*, u.name, u.phone
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    WHERE $where
    ORDER BY b.booking_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

/* =========================
   CATEGORY COUNTS (FIXED)
   ========================= */
$count_sql = "
    SELECT
        SUM(CASE WHEN patient_role = 'general' THEN 1 ELSE 0 END) AS general,
        SUM(CASE WHEN patient_role = 'cardiology' THEN 1 ELSE 0 END) AS cardiology,
        SUM(CASE WHEN patient_role = 'medicine' THEN 1 ELSE 0 END) AS medicine
    FROM bookings
    WHERE doctor_id = ?
      AND MONTH(booking_date) = MONTH(CURDATE())
      AND YEAR(booking_date) = YEAR(CURDATE())
";

$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("i", $doctor_id);
$count_stmt->execute();
$count_res = $count_stmt->get_result()->fetch_assoc();

$counts = [
    'general'     => $count_res['general'] ?? 0,
    'cardiology' => $count_res['cardiology'] ?? 0,
    'medicine'   => $count_res['medicine'] ?? 0
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Total Patients</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
body{
    background: linear-gradient(135deg,#06b6d4,#3b82f6,#9333ea);
    font-family:'Poppins',sans-serif;
    color:#fff;
    min-height:100vh;
    padding:30px 0;
}
.filter-btn{
    border-radius:30px;
    font-weight:600;
}
.active-filter{
    box-shadow:0 0 0 3px rgba(255,255,255,0.4);
}
</style>
</head>

<body>
<div class="container">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3>👥 Total Patients</h3>
    <a href="dashboard.php" class="btn btn-light">⬅ Back</a>
</div>

<!-- CATEGORY FILTER BUTTONS -->
<div class="d-flex gap-3 mb-4">
    <a href="total_patients.php"
       class="btn btn-outline-light filter-btn <?= $filter_category==''?'active-filter':'' ?>">
        All (<?= array_sum($counts) ?>)
    </a>

    <a href="total_patients.php?category=general"
       class="btn btn-outline-light filter-btn <?= $filter_category=='general'?'active-filter':'' ?>">
        General (<?= $counts['general'] ?>)
    </a>

    <a href="total_patients.php?category=cardiology"
       class="btn btn-outline-light filter-btn <?= $filter_category=='cardiology'?'active-filter':'' ?>">
        Cardiology (<?= $counts['cardiology'] ?>)
    </a>

    <a href="total_patients.php?category=medicine"
       class="btn btn-outline-light filter-btn <?= $filter_category=='medicine'?'active-filter':'' ?>">
        Medicine (<?= $counts['medicine'] ?>)
    </a>
</div>

<!-- SEARCH -->
<form method="GET" class="mb-4">
    <input type="hidden" name="category" value="<?= htmlspecialchars($filter_category) ?>">
    <input type="text" name="phone" class="form-control form-control-lg"
           placeholder="Search by phone"
           value="<?= htmlspecialchars($search_phone) ?>">
</form>

<!-- TABLE -->
<div class="table-responsive">
<table class="table table-hover text-white">
<thead>
<tr>
    <th>#</th>
    <th>Name</th>
    <th>Phone</th>
    <th>Date</th>
    <th>Status</th>
    <th>Category</th>
</tr>
</thead>
<tbody>
<?php if ($result->num_rows > 0): $i = 1; ?>
<?php while ($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['phone']) ?></td>
    <td><?= date('d M Y', strtotime($row['booking_date'])) ?></td>
    <td><?= ucfirst($row['status']) ?></td>
    <td><?= ucfirst($row['patient_role']) ?></td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="6" class="text-center">No patients found</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>

</div>
</body>
</html>
