<?php
require 'auth.php';
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_foto = $_POST['id_foto'];
    
    // 1. Recoger datos
    $dvd = $_POST['dvd'];
    $carpeta = $_POST['carpeta'];
    $ubicacion = $_POST['ubicacion'];
    $fecha = $_POST['fecha'];

    // 2. Actualizar la tabla FOTOS
    $sql = "UPDATE Fotos SET dvd=?, nombre_carpeta=?, ubicacion=?, fecha=? WHERE id_foto=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $dvd, $carpeta, $ubicacion, $fecha, $id_foto);
    
    if ($stmt->execute()) {
        
        // 3. Actualizar PERSONAS
        $conn->query("DELETE FROM Fotos_Personas WHERE id_foto = $id_foto");

        $stmt_p = $conn->prepare("INSERT INTO Fotos_Personas (id_foto, id_persona) VALUES (?, ?)");
        
        for ($i = 1; $i <= 10; $i++) {
            if (!empty($_POST["persona_$i"])) {
                $id_persona = $_POST["persona_$i"];
                $stmt_p->bind_param("ii", $id_foto, $id_persona);
                $stmt_p->execute();
            }
        }
        
        header("Location: ver_detalle.php?id=$id_foto&status=ok");
    } else {
        echo "Error al guardar: " . $conn->error;
    }
} else {
    header("Location: indexk2.php");
}
?>