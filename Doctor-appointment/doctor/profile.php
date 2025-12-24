<?php
require '../middleware.php';
authCheck('doctor');
require '../config/db.php';

$doctor_id = $_SESSION['user']['id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = $_POST['available_date'];
    $slots = $_POST['slots'];

    $stmt = $conn->prepare("INSERT INTO availability (doctor_id, available_date, slots) VALUES (?, ?, ?)");
    $stmt->bind_param("isi", $doctor_id, $date, $slots);
    $stmt->execute();
    $success = "Availability added successfully!";
}

// Fetch existing availability
$result = $conn->query("SELECT * FROM availability WHERE doctor_id=$doctor_id ORDER BY available_date ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Profile</title>
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">

    <h3>Welcome, Dr. <?= $_SESSION['user']['name']; ?></h3>
    <hr>

    <?php if(isset($success)) { ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php } ?>

    <h5>Add Available Date</h5>
    <form method="POST">
        <div class="row">
            <div class="col-md-4">
                <input type="date" name="available_date" class="form-control" required>
            </div>
            <div class="col-md-4">
                <input type="number" name="slots" class="form-control" placeholder="Number of Slots" required>
            </div>
            <div class="col-md-4">
                <button class="btn btn-success">Add Availability</button>
            </div>
        </div>
    </form>

    <hr>
    <h5>Existing Availability</h5>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Date</th>
                <th>Slots</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $row['available_date'] ?></td>
                    <td><?= $row['slots'] ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

</div>
</body>
</html>
