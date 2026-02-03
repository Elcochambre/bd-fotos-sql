<?php
// ajax_guardar_persona.php
require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $estado = $conn->real_escape_string($_POST['estado']);

    // 1. Comprobar si ya existe
    $check = $conn->query("SELECT id_persona FROM Personas WHERE nombre = '$nombre'");
    if ($check->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => '¡Esa persona ya existe!']);
        exit;
    }

    // 2. Insertar
    $sql = "INSERT INTO Personas (nombre, estado) VALUES ('$nombre', '$estado')";
    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success', 'id' => $conn->insert_id, 'nombre' => $nombre, 'estado' => $estado]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error SQL: ' . $conn->error]);
    }
}
?>