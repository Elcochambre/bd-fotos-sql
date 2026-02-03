<?php
require 'auth.php';
include 'conexion.php';

$estilo_fondo = "background: #0a0e17; color: white; display: flex; align-items: center; justify-content: center; height: 100vh; font-family: sans-serif;";
$estilo_card = "background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(223, 255, 0, 0.3); padding: 40px; border-radius: 20px; text-align: center;";

$mensaje = "";
$icono = "❌";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $dvd = $_POST['dvd'];
    $carpeta = $_POST['carpeta'];
    $ubicacion = $_POST['ubicacion'];
    $fecha = $_POST['fecha'];
    
    // VARIABLES PARA LA FOTO
    $imagenData = NULL;

    // COMPROBAR SI SE SUBIÓ FOTO
    if (isset($_FILES['foto_archivo']) && $_FILES['foto_archivo']['error'] == 0) {
        // Ya no guardamos el nombre, solo el contenido binario
        $imagenData = file_get_contents($_FILES['foto_archivo']['tmp_name']);
    }

    // INSERTAR (Sin nombre_archivo)
    // Cambiamos la consulta y los tipos: ahora son 4 strings (ssss) + 1 blob (b)
    $stmt = $conn->prepare("INSERT INTO Fotos (nombre_carpeta, dvd, ubicacion, fecha, foto_muestra) VALUES (?, ?, ?, ?, ?)");
    
    $stmt->bind_param("ssssb", $carpeta, $dvd, $ubicacion, $fecha, $null);
    
    if($imagenData != NULL) {
        $stmt->send_long_data(4, $imagenData); // El blob es ahora el parámetro número 5 (índice 4 en cero-based? No, send_long_data usa índice 0-based relativo o parámetro? Es el índice del parámetro, el 4º '?' es fecha, el 5º es foto. Revisemos: 1=carpeta, 2=dvd, 3=ubicacion, 4=fecha, 5=foto)
        // Corrección: send_long_data usa el índice del parámetro empezando en 0. 
        // Params: 0->carpeta, 1->dvd, 2->ubicacion, 3->fecha, 4->foto.
        $stmt->send_long_data(4, $imagenData);
    }

    if ($stmt->execute()) {
        $id_foto = $conn->insert_id;
        $icono = "✅";
        $mensaje = "Registro guardado correctamente en <strong>DVD: $dvd</strong>";

        // Insertar PERSONAS
        $stmt_p = $conn->prepare("INSERT INTO Fotos_Personas (id_foto, id_persona) VALUES (?, ?)");
        for ($i = 1; $i <= 10; $i++) {
            if (!empty($_POST["persona_$i"])) {
                $stmt_p->bind_param("ii", $id_foto, $_POST["persona_$i"]);
                $stmt_p->execute();
            }
        }
    } else {
        $mensaje = "Error SQL: " . $stmt->error;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<body style="<?php echo $estilo_fondo; ?>">
    <div style="<?php echo $estilo_card; ?>">
        <h1 style="font-size: 4rem; margin: 0;"><?php echo $icono; ?></h1>
        <h3 style="color: #dfff00; margin-top: 20px;"><?php echo $mensaje; ?></h3>
        <br>
        <a href="subir_foto.php" style="color: white; text-decoration: none; border: 1px solid white; padding: 10px 20px; border-radius: 50px;">Nuevo Registro</a>
        <a href="indexk2.php" style="color: #0a0e17; background: #dfff00; text-decoration: none; padding: 10px 20px; border-radius: 50px; font-weight: bold; margin-left: 10px;">Ir al Buscador</a>
    </div>
</body>
</html>