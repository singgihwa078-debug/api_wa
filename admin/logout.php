<?php
session_start();
unset($_SESSION["admin_id"], $_SESSION["admin_nama"], $_SESSION["admin_email"], $_SESSION["admin_csrf"]);
header("Location: login.php");
exit;