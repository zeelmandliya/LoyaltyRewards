<?php require __DIR__ . '/../includes/bootstrap.php';
session_destroy(); header('Location: ' . base_url() . '/admin/login.php');
