<?php
session_start();
if (!isset($_SESSION['usuario_validado']) || $_SESSION['usuario_validado'] !== true) { header("Location: indexk.php"); exit(); }
require 'conexion.php';

if (!isset($_GET['id'])) { header("Location: indexk2.php"); exit(); }
$id_foto = $conn->real_escape_string($_GET['id']);
$mensaje_ok = isset($_GET['status']) && $_GET['status'] == 'ok';

// 1. CONSULTA PRINCIPAL
$foto = $conn->query("SELECT * FROM Fotos WHERE id_foto = $id_foto")->fetch_assoc();
if(!$foto) die("No existe");

// 2. OBTENER PERSONAS ASIGNADAS (CLASIFICADAS)
$sql_asignados = "SELECT p.id_persona, p.nombre, p.estado 
                  FROM Fotos_Personas fp 
                  JOIN Personas p ON fp.id_persona = p.id_persona 
                  WHERE fp.id_foto = $id_foto 
                  ORDER BY p.nombre ASC";
$res_asignados = $conn->query($sql_asignados);

$vivos = [];
$no_gratos = []; // Aquí meteremos muertos y gentuza
$ids_asignados_simple = []; // Para pre-rellenar los selects al editar

while($p = $res_asignados->fetch_assoc()) {
    $ids_asignados_simple[] = $p['id_persona'];
    if($p['estado'] == 'Vivo') {
        $vivos[] = $p;
    } else {
        $no_gratos[] = $p;
    }
}

// 3. OBTENER TODAS LAS PERSONAS (Para los desplegables de edición)
// Orden: Vivos primero, luego el resto
$res_all = $conn->query("SELECT id_persona, nombre, estado FROM Personas ORDER BY CASE WHEN estado = 'Vivo' THEN 1 ELSE 2 END, nombre ASC");
$todas_personas = [];
while($r = $res_all->fetch_assoc()) $todas_personas[] = $r;

// 4. OBTENER OTROS REGISTROS DEL MISMO DVD
$dvd_actual = $conn->real_escape_string($foto['dvd']);
$res_dvd = $conn->query("SELECT id_foto, nombre_carpeta, fecha FROM Fotos WHERE dvd = '$dvd_actual' AND id_foto != $id_foto ORDER BY fecha DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Ficha: <?php echo $foto['nombre_carpeta']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #0a0e17;
            background-image: linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px; color: #ccc; font-family: 'Inter', sans-serif; padding-top: 20px; min-height: 100vh; font-size: 0.95rem;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; padding: 30px;
        }
        
        /* TEXTOS NEON */
        .neon-title { color: #dfff00; text-shadow: 0 0 20px rgba(223, 255, 0, 0.3); font-weight: 800; text-transform: uppercase; font-size: 2rem; line-height: 1.1; }
        .neon-label { color: #dfff00; font-weight: bold; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 2px; margin-bottom: 5px; display: block; }
        .neon-red-label { color: #ff003c; text-shadow: 0 0 10px rgba(255, 0, 60, 0.5); font-weight: 800; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 2px; margin-top: 20px; display: block; border-bottom: 1px solid #ff003c; padding-bottom: 5px; }
        
        /* CAJA DVD (Modo Lectura) */
        .dvd-box {
            border: 2px solid #dfff00; color: #dfff00; padding: 5px 15px; border-radius: 8px; font-weight: 800; font-size: 1.5rem; box-shadow: 0 0 15px rgba(223, 255, 0, 0.2); display: inline-block;
        }

        /* INPUTS PARA EDITAR */
        .input-edit {
            background: rgba(0,0,0,0.5); border: 1px solid #dfff00; color: #fff; border-radius: 6px; padding: 8px 12px; width: 100%; margin-bottom: 10px; font-size: 1rem;
        }
        
        /* BADGES PERSONAS */
        .badge-person { background: rgba(223, 255, 0, 0.1); border: 1px solid #dfff00; color: #dfff00; padding: 8px 12px; border-radius: 6px; margin: 0 5px 5px 0; display: inline-block; }
        .badge-red { background: rgba(255, 0, 60, 0.1); border: 1px solid #ff003c; color: #ff003c; padding: 8px 12px; border-radius: 6px; margin: 0 5px 5px 0; display: inline-block; font-weight: bold; }

        .foto-preview { max-height: 400px; width: 100%; object-fit: contain; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); background: #000; box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
        
        #edit-form-container { display: none; } /* Oculto por defecto */
        #read-mode-container { display: block; }
        
        .btn-save { background: #dfff00; color: #000; font-weight: 800; border: none; width: 100%; padding: 12px; border-radius: 8px; margin-top: 20px; }
        .btn-save:hover { background: #eaff4d; box-shadow: 0 0 15px rgba(223, 255, 0, 0.4); }

        .btn-lapiz { background: transparent; border: 1px solid rgba(255,255,255,0.2); color: #fff; border-radius: 50%; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; cursor: pointer; transition: 0.3s; }
        .btn-lapiz:hover { background: #dfff00; color: #000; border-color: #dfff00; box-shadow: 0 0 15px #dfff00; }
        
        /* Estilo activo para el lápiz */
        .btn-lapiz.active { background: #dfff00; color: #000; box-shadow: 0 0 15px #dfff00; }
    </style>
</head>
<body>

<div class="container pb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <button onclick="history.back()" class="btn btn-outline-secondary">← VOLVER</button>
        <div class="d-flex gap-3 align-items-center">
            <?php if($mensaje_ok): ?>
                <span class="badge bg-success text-white px-3 py-2">✅ GUARDADO</span>
            <?php endif; ?>
            <button type="button" class="btn-lapiz" id="btnToggleEdit" title="Editar ficha">✏️</button>
        </div>
    </div>

    <div class="row g-5">
        
        <div class="col-lg-5 text-center">
            <?php if($foto['foto_muestra']): ?>
                <img src="data:image/jpeg;base64,<?php echo base64_encode($foto['foto_muestra']); ?>" class="foto-preview mb-4">
            <?php else: ?>
                <div class="py-5 text-muted border border-secondary rounded mb-4">Sin imagen</div>
            <?php endif; ?>

            <div class="glass-panel p-0 overflow-hidden text-start">
                <div class="p-3 border-bottom border-secondary bg-black bg-opacity-25">
                    <small class="neon-label mb-0">MÁS EN ESTE DISCO</small>
                </div>
                <div class="list-group list-group-flush">
                    <?php while($item = $res_dvd->fetch_assoc()): ?>
                        <a href="ver_detalle.php?id=<?php echo $item['id_foto']; ?>" class="list-group-item list-group-item-action bg-transparent text-secondary border-secondary d-flex justify-content-between">
                            <span class="text-truncate" style="max-width: 200px;">📁 <?php echo $item['nombre_carpeta']; ?></span>
                            <small><?php echo date("d/m/Y", strtotime($item['fecha'])); ?></small>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass-panel h-100">
                
                <form action="editar_foto.php" method="post">
                    <input type="hidden" name="id_foto" value="<?php echo $foto['id_foto']; ?>">

                    <div id="read-mode-container">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div>
                                <span class="neon-label">EVENTO</span>
                                <h1 class="neon-title"><?php echo $foto['nombre_carpeta']; ?></h1>
                            </div>
                            <div class="text-center">
                                <span class="neon-label">DVD</span>
                                <div class="dvd-box"><?php echo $foto['dvd']; ?></div>
                            </div>
                        </div>

                        <div class="row mb-5">
                            <div class="col-6">
                                <span class="neon-label">📍 UBICACIÓN</span>
                                <span class="fs-4 text-white"><?php echo $foto['ubicacion']; ?></span>
                            </div>
                            <div class="col-6">
                                <span class="neon-label">📅 FECHA</span>
                                <span class="fs-4 text-white"><?php echo date("d/m/Y", strtotime($foto['fecha'])); ?></span>
                            </div>
                        </div>

                        <span class="neon-label border-bottom border-secondary pb-2 mb-3">PERSONAS ETIQUETADAS</span>
                        
                        <div class="mb-3">
                            <?php if(count($vivos) > 0): ?>
                                <?php foreach($vivos as $p): ?>
                                    <span class="badge-person"><?php echo $p['nombre']; ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-muted fst-italic">No hay personas vivas etiquetadas.</span>
                            <?php endif; ?>
                        </div>

                        <?php if(count($no_gratos) > 0): ?>
                            <span class="neon-red-label">⚠️ GENTUZA / FALLECIDOS</span>
                            <div class="mt-2">
                                <?php foreach($no_gratos as $p): ?>
                                    <?php 
                                        $icono = ($p['estado'] == 'Muerto') ? '💀 ' : '🐀 ';
                                    ?>
                                    <span class="badge-red"><?php echo $icono . $p['nombre']; ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div id="edit-form-container">
                        <h4 class="text-neon mb-4">✏️ EDITANDO REGISTRO</h4>
                        
                        <div class="mb-3">
                            <label class="neon-label">NOMBRE EVENTO</label>
                            <input type="text" name="carpeta" class="input-edit" value="<?php echo htmlspecialchars($foto['nombre_carpeta']); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="neon-label">DVD / DISCO DURO</label>
                            <input type="text" name="dvd" class="input-edit fw-bold text-warning" style="font-size: 1.2rem;" value="<?php echo htmlspecialchars($foto['dvd']); ?>">
                        </div>

                        <div class="row mb-4">
                            <div class="col-6">
                                <label class="neon-label">UBICACIÓN</label>
                                <input type="text" name="ubicacion" class="input-edit" value="<?php echo htmlspecialchars($foto['ubicacion']); ?>">
                            </div>
                            <div class="col-6">
                                <label class="neon-label">FECHA</label>
                                <input type="date" name="fecha" class="input-edit" value="<?php echo $foto['fecha']; ?>">
                            </div>
                        </div>

                        <label class="neon-label mb-2">EDITAR ETIQUETAS (10 HUECOS)</label>
                        <div class="row g-2">
                            <?php for($i=0; $i<10; $i++): 
                                // Ojo: $ids_asignados_simple tiene los IDs. Usamos isset para pre-rellenar.
                                $seleccionado = isset($ids_asignados_simple[$i]) ? $ids_asignados_simple[$i] : ''; 
                            ?>
                            <div class="col-6">
                                <select name="persona_<?php echo $i+1; ?>" class="input-edit form-select-sm" style="background: #111;">
                                    <option value="">- Vacío -</option>
                                    <?php foreach($todas_personas as $p): ?>
                                        <?php 
                                            $mark = '';
                                            if($p['estado'] == 'Muerto') $mark = '💀 ';
                                            if($p['estado'] == 'Gentuza') $mark = '🐀 ';
                                        ?>
                                        <option value="<?php echo $p['id_persona']; ?>" <?php if($p['id_persona'] == $seleccionado) echo 'selected'; ?>>
                                            <?php echo $mark . $p['nombre']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endfor; ?>
                        </div>

                        <button type="submit" class="btn-save">GUARDAR CAMBIOS</button>
                    </div>
                    </form>
            </div>
        </div>
    </div>
</div>

<script>
    const btnToggle = document.getElementById('btnToggleEdit');
    const readContainer = document.getElementById('read-mode-container');
    const editContainer = document.getElementById('edit-form-container');
    let isEditing = false;

    btnToggle.addEventListener('click', function() {
        isEditing = !isEditing;
        if (isEditing) {
            readContainer.style.display = 'none';
            editContainer.style.display = 'block';
            this.classList.add('active'); // Activa el brillo del botón
        } else {
            readContainer.style.display = 'block';
            editContainer.style.display = 'none';
            this.classList.remove('active');
        }
    });
</script>

</body>
</html>