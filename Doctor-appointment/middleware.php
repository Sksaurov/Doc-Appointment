<?php
session_start();

function authCheck($role) {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== $role) {
        header("Location: ../auth/login.php");
        exit;
    }
}
