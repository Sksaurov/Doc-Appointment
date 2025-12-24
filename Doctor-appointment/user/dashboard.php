<?php
require '../middleware.php';
authCheck('user');
require '../config/db.php';

$user_id = $_SESSION['user']['id'];



$pending = $conn->query("
    SELECT b.*, u.name as doctor_name
    FROM bookings b
    JOIN users u ON b.doctor_id = u.id
    WHERE b.user_id = $user_id AND b.status='pending'
    ORDER BY booking_date DESC
");

$checked = $conn->query("
    SELECT b.*, u.name as doctor_name
    FROM bookings b
    JOIN users u ON b.doctor_id = u.id
    WHERE b.user_id = $user_id AND b.status='checked'
    ORDER BY booking_date DESC
");

$pending_count = $pending->num_rows;
$checked_count = $checked->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Patient Dashboard</title>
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
.container{
    max-width:1100px;
}

/* Header */
.dashboard-header{
    background: linear-gradient(135deg,#3b82f6,#06b6d4,#9333ea);
    color:#fff;
    border-radius:25px;
    padding:40px 30px;
    margin-bottom:35px;
    box-shadow:0 25px 60px rgba(0,0,0,0.25);
    text-align:center;
    transition:.3s;
}
.dashboard-header:hover{
    transform:translateY(-5px);
}

/* Book Appointment Card */
.book-card{
    background: linear-gradient(135deg,#facc15,#f472b6);
    color:#fff;
    border-radius:20px;
    padding:40px;
    text-align:center;
    box-shadow:0 20px 50px rgba(0,0,0,0.2);
    transition:.3s;
}
.book-card:hover{
    transform:translateY(-8px);
    box-shadow:0 30px 60px rgba(0,0,0,0.3);
}
.book-card a{
    text-decoration:none;
    margin-top:15px;
    display:inline-block;
}

/* Stats */
.stat-card{
    border-radius:20px;
    padding:25px;
    color:#fff;
    font-weight:600;
    text-align:center;
    transition:.3s;
    box-shadow:0 12px 30px rgba(0,0,0,0.15);
}
.stat-card:hover{
    transform:translateY(-6px);
    box-shadow:0 25px 60px rgba(0,0,0,0.25);
}
.stat-warning{ background: linear-gradient(135deg,#f59e0b,#facc15);}
.stat-success{ background: linear-gradient(135deg,#10b981,#6ee7b7);}
.stat-info{ background: linear-gradient(135deg,#3b82f6,#60a5fa);}
.stat-danger{ background: linear-gradient(135deg,#ef4444,#f87171);}

/* Glass Cards for Tables */
.glass-card{
    background: rgba(255,255,255,0.12);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius:20px;
    padding:30px;
    margin-bottom:30px;
    box-shadow:0 20px 50px rgba(0,0,0,0.2);
    transition:.3s;
}
.glass-card:hover{
    transform:translateY(-5px);
    box-shadow:0 30px 60px rgba(0,0,0,0.25);
}

/* Table Styles */
.table thead{
    background: linear-gradient(135deg,#3b82f6,#9333ea);
    color:#fff;
}
.table tbody tr:hover{
    background: rgba(255,255,255,0.1);
    color:#fff;
}

/* Glowing Continuous Book Appointment Button */
.btn-main {
    background: linear-gradient(45deg, #ffdd00, #f59e0b, #ff0000);
    background-size: 400% 400%;
    color:#1e3c72;
    border:none;
    font-weight:700;
    padding:15px 35px;
    border-radius:40px;
    font-size:1.1rem;
    box-shadow: 0 0 20px rgba(255,221,0,0.8);
    animation: glowPulse 2s infinite, gradientShift 4s ease infinite;
}

/* Glow pulse effect */
@keyframes glowPulse {
    0%, 100% { box-shadow: 0 0 20px rgba(255,221,0,0.8), 0 0 40px rgba(255,153,0,0.5); }
    50% { box-shadow: 0 0 30px rgba(255,221,0,1), 0 0 60px rgba(255,153,0,0.8); }
}

/* Gradient shift animation */
@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* Prescription Button Fix */
.btn-prescription {
    background-color: #ffdd00;  
    color: #1e3c72;             
    border: none;
    font-weight: 600;
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 0.85rem;
    transition: 0.3s;
}
.btn-prescription:hover {
    background-color: #f59e0b;
    color: #fff;
    transform: translateY(-2px);
}

/* Section Titles */
.section-title{
    font-weight:700;
    font-size:1.5rem;
    color:#fff;
    margin-bottom:20px;
}

/* Badges */
.badge{
    font-weight:500;
    font-size:.95rem;
    padding:.5em 1em;
    border-radius:12px;
}

/* Footer */
.footer{
    text-align:center;
    color:#fff;
    margin-top:40px;
}
</style>
</head>
<body>

<div class="container">

   

    <!-- Book Appointment -->
    <div class="book-card mb-4">
        <h3>Book Your Doctor Visit</h3>
        <p>Choose your preferred doctor and reserve your visiting slot instantly.</p>
        <a href="book_appointment.php" class="btn btn-main mt-2">Book Appointment</a>
    </div>

    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="stat-card stat-warning">
                <h2><?= $pending_count ?></h2>
                <span>Pending Appointments</span>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="stat-card stat-success">
                <h2><?= $checked_count ?></h2>
                <span>Checked Appointments</span>
            </div>
        </div>
    </div>

    <!-- Pending Appointments -->
    <div class="glass-card p-4">
        <h5 class="section-title">⏳ Pending Appointments</h5>
        <?php if($pending_count>0){ ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i=1; while($row=$pending->fetch_assoc()){ ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                        <td><?= $row['booking_date'] ?></td>
                        <td><span class="badge bg-warning"><?= ucfirst($row['status']) ?></span></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } else { ?>
            <p class="text-white">No pending appointments.</p>
        <?php } ?>
    </div>

    <!-- Checked Appointments -->
    <div class="glass-card p-4">
        <h5 class="section-title">✅ Checked Appointments</h5>
        <?php if($checked_count>0){ ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Prescription</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i=1; while($row=$checked->fetch_assoc()){ ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                        <td><?= $row['booking_date'] ?></td>
                        <td>
                            <?php if(!empty($row['prescription'])): ?>
                                <a href="../uploads/<?= htmlspecialchars($row['prescription']) ?>" target="_blank" class="btn btn-prescription btn-sm">View</a>
                            <?php else: ?>
                                <span class="text-white-50">No prescription</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-success"><?= ucfirst($row['status']) ?></span></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } else { ?>
            <p class="text-white">No checked appointments yet.</p>
        <?php } ?>
    </div>
   
     <div class="dashboard-header">

        <a href="../auth/logout.php" class="btn btn-main mt-3">Logout</a>
    </div>

    <div class="footer">
        &copy; <?= date('Y') ?> Dr. Sisir Basak. All rights reserved.
    </div>

</div>
</body>
</html>

