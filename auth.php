<?php
session_start();

if (!isset($_SESSION['usuario_validado']) || $_SESSION['usuario_validado'] !== true) {
    header("Location: indexk.php"); 
    exit();
}
?>