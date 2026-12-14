<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION["admin_id"])) {
    echo json_encode(["success" => false, "message" => "Sesi admin tidak valid, silakan login ulang."]);
    exit;
}

require_once "../../config/database.php";
require_once "../../functions/fonnte.php";

if (!hash_equals($_SESSION["admin_csrf"] ?? "", $_POST["csrf_token"] ?? "")) {
    echo json_encode(["success" => false, "message" => "Sesi form sudah kedaluwarsa, silakan muat ulang halaman."]);
    exit;
}

$action = $_POST["action"] ?? "";
$admin_id = (int) $_SESSION["admin_id"];

function validasiUmum($nama, $email, $no_hp, &$errors) {
    if ($nama === "") $errors[] = "Nama tidak boleh kosong.";
    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Format email tidak valid.";
    if ($no_hp === "" || !preg_match('/^62[0-9]{8,14}$/', $no_hp)) $errors[] = "No. WhatsApp tidak valid. Contoh: 08123456789 atau 628123456789.";
}

if ($action === "create") {

    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = formatNomor(trim($_POST["no_hp"] ?? ""));
    $password = $_POST["password"] ?? "";
    $role = ($_POST["role"] ?? "user") === "admin" ? "admin" : "user";

    $errors = [];
    validasiUmum($nama, $email, $no_hp, $errors);
    if (strlen($password) < 8) $errors[] = "Password minimal 8 karakter.";

    if (empty($errors)) {
        $stmtCek = $conn->prepare("SELECT id FROM users WHERE email = ? OR no_hp = ? LIMIT 1");
        $stmtCek->bind_param("ss", $email, $no_hp);
        $stmtCek->execute();
        if ($stmtCek->get_result()->fetch_assoc()) {
            $errors[] = "Email atau No. WhatsApp sudah dipakai user lain.";
        }
        $stmtCek->close();
    }

    if (!empty($errors)) {
        echo json_encode(["success" => false, "message" => implode(" ", $errors)]);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $nama, $email, $no_hp, $hash, $role);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "User \"$nama\" berhasil ditambahkan."]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal menyimpan ke database."]);
    }
    $stmt->close();

} elseif ($action === "update") {

    $id = (int) ($_POST["id"] ?? 0);
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = formatNomor(trim($_POST["no_hp"] ?? ""));
    $password = $_POST["password"] ?? "";
    $role = ($_POST["role"] ?? "user") === "admin" ? "admin" : "user";

    $errors = [];
    if ($id <= 0) $errors[] = "User tidak ditemukan.";
    validasiUmum($nama, $email, $no_hp, $errors);
    if ($password !== "" && strlen($password) < 8) $errors[] = "Password baru minimal 8 karakter.";

    // Cegah admin menurunkan role dirinya sendiri jadi user biasa (biar tidak terkunci dari admin panel)
    if ($id === $admin_id && $role !== "admin") {
        $errors[] = "Kamu tidak bisa mengubah role akunmu sendiri menjadi user biasa.";
    }

    if (empty($errors)) {
        $stmtCek = $conn->prepare("SELECT id FROM users WHERE (email = ? OR no_hp = ?) AND id != ? LIMIT 1");
        $stmtCek->bind_param("ssi", $email, $no_hp, $id);
        $stmtCek->execute();
        if ($stmtCek->get_result()->fetch_assoc()) {
            $errors[] = "Email atau No. WhatsApp sudah dipakai user lain.";
        }
        $stmtCek->close();
    }

    if (!empty($errors)) {
        echo json_encode(["success" => false, "message" => implode(" ", $errors)]);
        exit;
    }

    if ($password !== "") {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET nama = ?, email = ?, no_hp = ?, role = ?, password = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $nama, $email, $no_hp, $role, $hash, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET nama = ?, email = ?, no_hp = ?, role = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $nama, $email, $no_hp, $role, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "User \"$nama\" berhasil diperbarui."]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal menyimpan perubahan."]);
    }
    $stmt->close();

} elseif ($action === "delete") {

    $id = (int) ($_POST["id"] ?? 0);

    if ($id <= 0) {
        echo json_encode(["success" => false, "message" => "User tidak ditemukan."]);
        exit;
    }
    if ($id === $admin_id) {
        echo json_encode(["success" => false, "message" => "Kamu tidak bisa menghapus akunmu sendiri dari sini."]);
        exit;
    }

    $conn->begin_transaction();
    try {
        $stmtDelLog = $conn->prepare("DELETE FROM log_whatsapp WHERE user_id = ?");
        $stmtDelLog->bind_param("i", $id);
        $stmtDelLog->execute();
        $stmtDelLog->close();

        $stmtDelUser = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmtDelUser->bind_param("i", $id);
        $stmtDelUser->execute();
        $affected = $stmtDelUser->affected_rows;
        $stmtDelUser->close();

        $conn->commit();

        if ($affected > 0) {
            echo json_encode(["success" => true, "message" => "User berhasil dihapus."]);
        } else {
            echo json_encode(["success" => false, "message" => "User tidak ditemukan."]);
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Gagal menghapus user."]);
    }

} else {
    echo json_encode(["success" => false, "message" => "Aksi tidak dikenal."]);
}