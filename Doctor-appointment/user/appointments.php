<?php
require '../middleware.php';
authCheck('user');
require '../config/db.php';

$user_id = $_SESSION['user']['id'];

// Fetch all bookings
$result = $conn->query("
    SELECT b.*, u.name as doctor_name 
    FROM bookings b 
    JOIN users u ON b.doctor_id=u.id 
    WHERE b.user_id=$user_id 
    ORDER BY booking_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Appointments</title>
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
    <h3>My Appointments</h3>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back to Dashboard</a>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Date</th>
                <th>Doctor</th>
                <th>Status</th>
                <th>Prescription</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $row['booking_date'] ?></td>
                    <td><?= $row['doctor_name'] ?></td>
                    <td><?= ucfirst($row['status']) ?></td>
                    <td>
                        <?php if(!empty($row['prescription'])){ ?>
                            <a href="../uploads/<?= $row['prescription'] ?>" target="_blank" class="btn btn-info btn-sm">View / Download</a>
                        <?php } else { echo '-'; } ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

</div>
</body>
</html>
