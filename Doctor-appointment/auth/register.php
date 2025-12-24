<?php
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $phone    = $_POST['phone'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = 'user';

    $address     = $_POST['address'];
    $gender      = $_POST['gender'];
    $birthdate   = $_POST['birthdate'];
    $blood_group = $_POST['blood_group'];

    // Calculate age
    $dob = new DateTime($birthdate);
    $today = new DateTime();
    $age = $today->diff($dob)->y;

    if (!preg_match('/^(?:\+8801|01)[3-9]\d{8}$/', $phone)) {
        $error = "Please enter a valid Bangladeshi phone number.";
    } elseif ($age < 1) {
        $error = "Please select a valid birthdate.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email=? OR phone=?");
        $check->bind_param("ss", $email, $phone);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $error = "Email or phone already registered.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO users
                (name,email,phone,password,role,address,gender,age,blood_group)
                VALUES (?,?,?,?,?,?,?,?,?)"
            );
            $stmt->bind_param(
                "sssssssis",
                $name,
                $email,
                $phone,
                $password,
                $role,
                $address,
                $gender,
                $age,
                $blood_group
            );

            if ($stmt->execute()) {
                $success = "Account created successfully!";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Account</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
body{
    margin:0;
    padding:40px 15px;
    font-family:'Poppins',sans-serif;
    min-height:100vh;
    background:linear-gradient(135deg,#4e73df,#1cc88a,#9333ea);
    display:flex;
    justify-content:center;
    align-items:center;
}
body::before{
    content:"";
    position:absolute;
    inset:-50%;
    background:linear-gradient(120deg,#4e73df,#1cc88a,#9333ea);
    animation:rotateBG 20s linear infinite;
    z-index:0;
}
@keyframes rotateBG{to{transform:rotate(360deg)}}

.register-card{
    position:relative;
    z-index:1;
    background:rgba(255,255,255,.12);
    backdrop-filter:blur(20px);
    border-radius:22px;
    padding:45px 38px;
    width:100%;
    max-width:440px;
    max-height:90vh;
    overflow-y:auto;
    box-shadow:0 25px 60px rgba(0,0,0,.35);
}

.register-card h3{
    color:#fff;
    font-weight:700;
    text-align:center;
    margin-bottom:30px;
}

.section-title{
    color:#ffdd00;
    font-size:.85rem;
    font-weight:600;
    letter-spacing:.08em;
    margin:25px 0 10px;
    text-transform:uppercase;
}

.form-control{
    border-radius:14px;
    padding:14px 16px;
    font-size:.95rem;
}

.form-label{
    font-size:.9rem;
}

.btn-gradient{
    background:linear-gradient(135deg,#ffdd00,#f59e0b);
    color:#1e3c72;
    font-weight:600;
    border-radius:30px;
    padding:14px;
    border:none;
    transition:.25s;
}
.btn-gradient:hover{
    transform:translateY(-2px);
}

.footer-text{
    font-size:.9rem;
    color:#eee;
    text-align:center;
}
.footer-text a{
    color:#ffdd00;
    font-weight:600;
}
</style>
</head>

<body>

<div class="register-card">
    <h3>Create Account</h3>

    <?php if(isset($error)){ ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php } ?>

    <?php if(isset($success)){ ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <div class="text-center">
            <a href="login.php" class="btn btn-gradient mt-3">Login</a>
        </div>
    <?php } ?>

    <?php if(!isset($success)){ ?>
    <form method="POST">

        <div class="section-title">Basic Information</div>

        <div class="mb-3">
            <label class="form-label text-white">Full Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label text-white">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label text-white">Phone</label>
            <input type="text" name="phone" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label text-white">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <div class="section-title">Personal Details</div>

        <div class="mb-3">
            <label class="form-label text-white">Address</label>
            <textarea name="address" class="form-control" rows="2" required></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label text-white">Gender</label>
            <select name="gender" class="form-control" required>
                <option value="">Select</option>
                <option>Male</option>
                <option>Female</option>
                <option>Other</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label text-white">Birthdate</label>
            <input type="date" name="birthdate" class="form-control" required>
        </div>

        <div class="mb-4">
            <label class="form-label text-white">Blood Group</label>
            <select name="blood_group" class="form-control" required>
                <option value="">Select</option>
                <option>A+</option><option>A-</option>
                <option>B+</option><option>B-</option>
                <option>AB+</option><option>AB-</option>
                <option>O+</option><option>O-</option>
            </select>
        </div>

        <button type="submit" class="btn btn-gradient w-100 btn-lg">
            Create Account
        </button>
    </form>

    <p class="mt-4 footer-text">
        Already have an account? <a href="login.php">Login</a>
    </p>
    <?php } ?>
</div>

</body>
</html>
