<?php

session_start();

require_once "../config/database.php";


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php");
    exit;
}


// ========================================
// 1. AMBIL DATA FORM
// ========================================

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";


// ========================================
// 2. VALIDASI DATA
// ========================================

$errors = [];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Format email tidak valid.";
}

if ($password === "") {
    $errors[] = "Password wajib diisi.";
}

if (!empty($errors)) {
    $pesanError = implode(" ", $errors);
    header("Location: ../login.php?error=" . urlencode($pesanError));
    exit;
}


// ========================================
// 3. CARI USER BERDASARKAN EMAIL
// ========================================

$stmt = $conn->prepare(
    "SELECT id, nama, email, no_hp, password FROM users WHERE email = ?"
);

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: ../login.php?error=" . urlencode("Email atau password salah."));
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();


// ========================================
// 4. VERIFIKASI PASSWORD
// ========================================

if (!password_verify($password, $user["password"])) {
    header("Location: ../login.php?error=" . urlencode("Email atau password salah."));
    exit;
}


// ========================================
// 5. SET SESSION
// ========================================

$_SESSION["user_id"] = $user["id"];
$_SESSION["nama"] = $user["nama"];
$_SESSION["email"] = $user["email"];
$_SESSION["no_hp"] = $user["no_hp"];


// ========================================
// 6. REDIRECT KE DASHBOARD
// ========================================

header("Location: ../dashboard.php");
exit;