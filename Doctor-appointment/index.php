<?php
session_start();
if(isset($_SESSION['user'])){
    if($_SESSION['user']['role']=='doctor'){
        header("Location: doctor/dashboard.php");
    }else{
        header("Location: user/user_dashboard.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<title>Dr. Shishir Basak - Clinic</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- Bootstrap & Google Fonts -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
body{
    font-family: 'Poppins', sans-serif;
    background:#f0f4f8;
    color:#1e293b;
}

/* NAVBAR */
nav.navbar{
    background: linear-gradient(135deg,#1e3c72,#2a5298);
    box-shadow: 0 5px 15px rgba(0,0,0,0.15);
}
nav a.nav-link{
    color:#fff; font-weight:500; transition:.3s;
}
nav a.nav-link:hover{ color:#ffdd00; }
.navbar-brand{ font-weight:700; font-size:1.5rem; }

/* HERO */
.hero{
    min-height:90vh;
    background: linear-gradient(135deg,#3b82f6,#06b6d4,#9333ea);
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    text-align:center;
    padding:80px 20px;
    border-radius:0 0 50px 50px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.25);
    position: relative;
}
.hero img{
    border-radius:50%;
    border: 6px solid #fff;
    width: 220px; height: 220px; object-fit:cover;
    margin-bottom:20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    animation: float 6s ease-in-out infinite;
}
@keyframes float{
    0%,100%{ transform: translateY(0px); }
    50%{ transform: translateY(-15px); }
}
.hero h1{ font-size:3rem; font-weight:700; margin-bottom:10px; }
.hero h4{ font-weight:500; margin-bottom:20px; }
.hero p{ font-size:1.1rem; margin-bottom:25px; }
.btn-primary{
    background: linear-gradient(135deg,#ffdd00,#f59e0b);
    color:#1e3c72;
    font-weight:600;
    padding:15px 35px;
    border-radius:30px;
    border:none;
    transition:.3s;
}
.btn-primary:hover{
    background: linear-gradient(135deg,#f59e0b,#e6c200);
    transform: translateY(-3px);
}

/* SECTION TITLES */
.section{
    padding:80px 0;
}
.section h3{
    font-size:2rem;
    font-weight:700;
    margin-bottom:50px;
    text-align:center;
    color:#1e3c72;
}

/* DOCTOR INFO */
.doctor-info p{
    font-size:1.05rem;
    line-height:1.6;
    margin-bottom:12px;
}

/* SERVICE CARDS */
.service-card{
    border:none;
    border-radius:20px;
    padding:30px 20px;
    text-align:center;
    background: linear-gradient(135deg,#3b82f6,#06b6d4);
    color:#fff;
    font-weight:600;
    box-shadow:0 10px 30px rgba(0,0,0,0.15);
    transition:.4s;
}
.service-card:hover{
    transform: translateY(-10px) scale(1.05);
    box-shadow:0 20px 50px rgba(0,0,0,0.25);
}

/* FOOTER */
footer{
    background: linear-gradient(135deg,#1e3c72,#2a5298);
    color:#fff;
    text-align:center;
    padding:25px 0;
    font-weight:500;
}

/* MEDIA QUERIES */
@media(max-width:768px){
    .hero h1{ font-size:2.2rem; }
    .hero h4{ font-size:1rem; }
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#">Dr. Shishir Basak</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="#hero">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#doctor-info">Doctor Info</a></li>
        <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
        <li class="nav-item"><a class="nav-link" href="auth/login.php">Login</a></li>
        <li class="nav-item"><a class="nav-link" href="auth/register.php">Register</a></li>
        <li class="nav-item"><a class="nav-link btn btn-light btn-sm ms-2" href="auth/login.php">Book Appointment</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Hero Section -->
<section class="hero" id="hero">
    <div class="container">
        <img src="uploads/images.jpeg" alt="Dr. Sisir Basak">
        <h1>অধ্যাপক ডাঃ. শিশির বসাক</h1>
        <h4>এমবিবিএস (ডিএমসি), এমডি (কার্ডিওলজি), এমআরসিপি (ইউ কে) | মেডিসিন ও হৃদরোগ বিশেষজ্ঞ</h4>
        <p>Providing compassionate and professional healthcare for every patient.</p>
        <a href="auth/login.php" class="btn btn-primary btn-lg mt-3">Book Appointment</a>
    </div>
</section>

<!-- Doctor Details -->
<section class="section" id="doctor-info">
    <div class="container doctor-info">
        <h3>Doctor Information</h3>
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <p><strong>Current Position:</strong> অধ্যাপক, মেডিসিন, X মেডিকেল কলেজ, সিলেট</p>
                <p><strong>Chamber:</strong> x,y, সিলেট</p>
                <p><strong>Serial Booking:</strong> সকাল ১০:৩০মি. থেকে</p>
                <p><strong>Patient Viewing Time:</strong> রাত ৪:০০ - রাত ৯:০০ পর্যন্ত (4:00 PM - 9:00 PM)</p>
                <p><strong>Off Days:</strong> শুক্র, শনি এবং অন্যান্য সরকারি ছুটির দিন বন্ধ</p>
                <p><strong>Contact Info:</strong> ০১৭০৭-০৭৯১৮৬, ০১৭০৭-০৭৯১৮৭</p>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section class="section" id="services">
    <div class="container">
        <h3>Services / Specialties</h3>
        <div class="row g-4">
            <div class="col-md-3 col-sm-6">
                <div class="card service-card">
                    <h5>General Consultation</h5>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card service-card">
                    <h5>Cardiology</h5>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card service-card">
                    <h5>Dermatology</h5>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card service-card">
                    <h5>Pediatrics</h5>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    &copy; <?= date('Y') ?> Dr. Sisir Basak. All rights reserved.
</footer>

</body>
</html>
