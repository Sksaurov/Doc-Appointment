<?php
session_start();
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = $_POST['login'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? OR phone=? LIMIT 1");
    $stmt->bind_param("ss", $login, $login);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            $_SESSION['user'] = $user;
            if ($user['role'] === 'doctor') {
                header("Location: ../doctor/dashboard.php");
            } else {
                header("Location: ../user/dashboard.php");
            }
            exit;
        } else {
            $error = "Invalid password";
        }
    } else {
        $error = "User not found with this email or phone";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - Doctor Appointment</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- Bootstrap & Google Fonts -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
body {
    margin:0;
    padding:0;
    font-family: 'Poppins', sans-serif;
    height:100vh;
    background: linear-gradient(135deg, #4e73df, #1cc88a, #9333ea);
    display:flex;
    justify-content:center;
    align-items:center;
    overflow:hidden;
}
body::before{
    content:"";
    position:absolute;
    top:-50%;
    left:-50%;
    width:200%;
    height:200%;
    background: linear-gradient(120deg, #4e73df, #1cc88a, #9333ea);
    animation: rotateBG 20s linear infinite;
    z-index:0;
}
@keyframes rotateBG{
    0%{ transform: rotate(0deg);}
    100%{ transform: rotate(360deg);}
}

.login-card {
    position: relative;
    z-index:1;
    background: rgba(255,255,255,0.12);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 50px 35px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    text-align:center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.login-card:hover{
    transform: translateY(-5px);
    box-shadow: 0 30px 60px rgba(0,0,0,0.35);
}

.login-card h3{
    font-weight:700;
    margin-bottom:30px;
    color:#fff;
    text-shadow: 1px 1px 5px rgba(0,0,0,0.3);
}
.form-control{
    border-radius:12px;
    padding:15px;
    font-size:1rem;
}
.form-control:focus{
    border-color:#ffdd00;
    box-shadow:0 0 10px rgba(255,221,0,0.5);
}
.btn-gradient{
    background: linear-gradient(135deg,#ffdd00,#f59e0b);
    color:#1e3c72;
    font-weight:600;
    border-radius:30px;
    padding:15px 35px;
    border:none;
    font-size:1rem;
    transition:.3s;
}
.btn-gradient:hover{
    background: linear-gradient(135deg,#f59e0b,#e6c200);
    color:#1e3c72;
    transform: translateY(-3px);
}

.alert{
    font-size:.95rem;
    border-radius:12px;
    box-shadow:0 5px 15px rgba(0,0,0,0.2);
}

.footer-text{
    font-size:.9rem;
    color:#eee;
}
.footer-text a{
    text-decoration:none;
    font-weight:600;
    color:#ffdd00;
    transition:.3s;
}
.footer-text a:hover{
    color:#fff;
    text-decoration:underline;
}
</style>
</head>
<body>

<div class="login-card">
    <h3>Welcome Back</h3>

    <?php if(isset($error)){ ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php } ?>

    <form method="POST">
        <div class="mb-4 text-start">
            <label class="form-label text-white">Email or Phone</label>
            <input type="text" name="login" class="form-control form-control-lg" placeholder="Enter email or phone" required>
        </div>
        <div class="mb-4 text-start">
            <label class="form-label text-white">Password</label>
            <input type="password" name="password" class="form-control form-control-lg" placeholder="Enter password" required>
        </div>
        <button type="submit" class="btn btn-gradient w-100 btn-lg">Login</button>
    </form>

    <p class="mt-4 footer-text">
        Don't have an account? <a href="register.php">Register here</a>
    </p>
</div>

</body>
</html>
