<?php
require 'auth.php';
require 'conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id_persona'];
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $estado = $conn->real_escape_string($_POST['estado']);

    if(empty($id) || empty($nombre)) {
        echo json_encode(['status' => 'error', 'message' => 'Faltan datos']);
        exit;
    }

    $sql = "UPDATE Personas SET nombre = '$nombre', estado = '$estado' WHERE id_persona = $id";
    
    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
}
?>