<?php 
require 'auth.php'; 
include 'conexion.php'; 

// 1. CARGAR DATOS PARA AUTOCOMPLETADO (DATOS REALES DE BD)
// Carpetas
$carpetas_existentes = [];
$r_c = $conn->query("SELECT DISTINCT nombre_carpeta FROM Fotos WHERE nombre_carpeta != '' ORDER BY nombre_carpeta ASC");
while($row = $r_c->fetch_assoc()) $carpetas_existentes[] = $row['nombre_carpeta'];

// Ubicaciones
$ubicaciones_existentes = [];
$r_u = $conn->query("SELECT DISTINCT ubicacion FROM Fotos WHERE ubicacion != '' ORDER BY ubicacion ASC");
while($row = $r_u->fetch_assoc()) $ubicaciones_existentes[] = $row['ubicacion'];

// 2. GENERAR HTML DE OPCIONES DE PERSONAS (Para usarlo luego en JS)
// Orden: Vivos primero, luego el resto
$sql_p = "SELECT id_persona, nombre, estado FROM Personas ORDER BY CASE WHEN estado = 'Vivo' THEN 1 ELSE 2 END, nombre ASC";
$res_p = $conn->query($sql_p);

$options_personas = '<option value="">Seleccionar Persona...</option>';
while($p = $res_p->fetch_assoc()) {
    $mark = '';
    if($p['estado'] == 'Muerto') $mark = '💀 ';
    if($p['estado'] == 'Gentuza') $mark = '🐀 ';
    // Escapamos comillas por si acaso
    $nombre_safe = htmlspecialchars($mark . $p['nombre'], ENT_QUOTES);
    $options_personas .= "<option value='{$p['id_persona']}'>$nombre_safe</option>";
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Nueva Foto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #0a0e17;
            background-image: linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px; color: #fff; font-family: 'Inter', sans-serif; padding-top: 40px; min-height: 100vh;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 40px;
        }
        .text-neon { color: #dfff00; }
        .form-label { color: #dfff00; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; }
        
        /* Inputs y Selects */
        .form-control, .form-select {
            background-color: rgba(0, 0, 0, 0.4); border: 1px solid rgba(255, 255, 255, 0.15); color: #fff; border-radius: 10px; padding: 12px;
        }
        .form-control:focus, .form-select:focus { border-color: #dfff00; box-shadow: 0 0 0 2px rgba(223, 255, 0, 0.2); color: #fff; }
        
        /* Botones */
        .btn-neon { background: #dfff00; color: #0a0e17; font-weight: 800; border: none; padding: 15px; width: 100%; border-radius: 10px; transition: 0.3s; }
        .btn-neon:hover { background: #eaff4d; box-shadow: 0 0 25px rgba(223, 255, 0, 0.4); }
        
        .btn-plus { 
            background: rgba(223, 255, 0, 0.1); border: 1px solid #dfff00; color: #dfff00; 
            width: 45px; height: 45px; border-radius: 10px; font-size: 1.5rem; display: flex; align-items: center; justify-content: center; transition: 0.3s; 
        }
        .btn-plus:hover { background: #dfff00; color: #000; cursor: pointer; }

        /* Preview */
        #preview-container {
            width: 100%; height: 300px; border: 2px dashed rgba(255,255,255,0.1); border-radius: 15px; display: flex; align-items: center; justify-content: center; overflow: hidden; background: rgba(0,0,0,0.2); margin-top: 10px;
        }
        #preview-image { max-width: 100%; max-height: 100%; display: none; }

        /* Modal */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; display: none; justify-content: center; align-items: center;
        }
        .modal-box {
            background: #111; border: 1px solid #dfff00; width: 90%; max-width: 500px; padding: 30px; border-radius: 20px; text-align: center; box-shadow: 0 0 30px rgba(223, 255, 0, 0.2); position: relative;
        }
        .btn-close-modal { position: absolute; top: 15px; right: 20px; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; }
        .status-btn {
            display: block; width: 100%; padding: 15px; margin-bottom: 10px; border: 1px solid #333; border-radius: 10px; background: rgba(255,255,255,0.05); color: white; font-weight: bold; transition: 0.2s; text-align: left;
        }
        .status-btn:hover { transform: scale(1.02); }
        .status-vivo:hover { background: rgba(25, 135, 84, 0.3); border-color: #198754; }
        .status-muerto:hover { background: rgba(220, 53, 69, 0.3); border-color: #dc3545; }
        .status-rata:hover { background: rgba(255, 193, 7, 0.2); border-color: #ffc107; color: #ffc107; }

        /* Animación de entrada para nuevos inputs */
        .fade-in { animation: fadeIn 0.3s ease-in; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="m-0 fw-bold">NUEVO REGISTRO <span class="text-neon">///</span></h2>
                <a href="indexk2.php" class="text-white text-decoration-none">← VOLVER</a>
            </div>

            <div class="glass-panel">
                <form id="formSubir" action="guardar_foto.php" method="post" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="mb-4 p-3 rounded" style="border: 1px solid #dfff00; background: rgba(223, 255, 0, 0.05);">
                                <label class="form-label">📀 Número / Nombre de DVD</label>
                                <input type="text" name="dvd" class="form-control" placeholder="Ej: 544" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nombre Carpeta / Evento</label>
                                <input type="text" name="carpeta" class="form-control" list="list-carpetas" autocomplete="off" placeholder="Escribe para buscar..." required>
                                <datalist id="list-carpetas">
                                    <?php foreach($carpetas_existentes as $c) echo "<option value='$c'>"; ?>
                                </datalist>
                            </div>

                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label">Ubicación</label>
                                    <input type="text" name="ubicacion" class="form-control" list="list-ubicaciones" autocomplete="off" placeholder="Ej: Madrid">
                                    <datalist id="list-ubicaciones">
                                        <?php foreach($ubicaciones_existentes as $u) echo "<option value='$u'>"; ?>
                                    </datalist>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label">Fecha</label>
                                    <input type="date" name="fecha" class="form-control">
                                </div>
                            </div>

                            <hr class="border-secondary my-4">

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <label class="form-label m-0">Etiquetar Personas</label>
                                <button type="button" class="btn btn-sm btn-outline-warning" style="font-size: 0.7rem;" onclick="abrirModalPersona()">+ NUEVA PERSONA</button>
                            </div>
                            
                            <div id="personas-wrapper">
                                <div class="d-flex gap-2 mb-2">
                                    <select name="persona_1" class="form-select persona-selector">
                                        <?php echo $options_personas; ?>
                                    </select>
                                    <button type="button" class="btn-plus" onclick="addPersonField()" title="Añadir otra persona">+</button>
                                </div>
                            </div>
                            <small class="text-muted fst-italic">Pulsa + para añadir más gente.</small>

                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Archivo de Foto (Opcional)</label>
                            <input type="file" name="foto_archivo" id="fotoInput" class="form-control mb-2" accept="image/*">
                            <div id="preview-container">
                                <span class="text-muted small">Vista previa</span>
                                <img id="preview-image" src="">
                            </div>
                            <button type="submit" class="btn btn-neon mt-4">GUARDAR REGISTRO</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalPersona">
    <div class="modal-box">
        <button class="btn-close-modal" onclick="cerrarModalPersona()">&times;</button>
        <h3 class="text-neon mb-4">CREAR NUEVA PERSONA</h3>
        
        <div class="mb-4 text-start">
            <label class="text-secondary small text-uppercase fw-bold mb-1">Nombre Completo</label>
            <input type="text" id="newPersonName" class="form-control form-control-lg bg-dark text-white border-secondary" placeholder="Ej: Tío Paco">
        </div>

        <p class="text-white fw-bold mb-3">¿En qué estado se encuentra?</p>

        <button class="status-btn status-vivo" onclick="guardarPersona('Vivo')">
            🟢 ESTÁ VIVO
        </button>

        <button class="status-btn status-muerto" onclick="guardarPersona('Muerto')">
            💀 ESTÁ MUERTO
        </button>

        <button class="status-btn status-rata" onclick="guardarPersona('Gentuza')">
            🐀 ES GENTUZA
        </button>
    </div>
</div>

<script>
    // --- LÓGICA DE AÑADIR HUECOS DINÁMICOS ---
    // Guardamos el HTML de las opciones en una variable JS (¡Magia de PHP!)
    const personasOptionsHTML = `<?php echo $options_personas; ?>`;
    let personaCount = 1;

    function addPersonField() {
        if (personaCount >= 10) {
            alert("Máximo 10 personas por foto.");
            return;
        }
        personaCount++;

        // Crear nuevo div
        const newDiv = document.createElement('div');
        newDiv.className = 'd-flex gap-2 mb-2 fade-in';
        newDiv.innerHTML = `
            <select name="persona_${personaCount}" class="form-select persona-selector">
                ${personasOptionsHTML}
            </select>
            <div style="width: 45px;"></div> `;

        document.getElementById('personas-wrapper').appendChild(newDiv);
    }

    // --- VISTA PREVIA ---
    document.getElementById('fotoInput').onchange = function (evt) {
        var tgt = evt.target || window.event.srcElement, files = tgt.files;
        if (FileReader && files && files.length) {
            var fr = new FileReader();
            fr.onload = function () {
                var img = document.getElementById('preview-image');
                img.src = fr.result; img.style.display = 'block';
                document.querySelector('#preview-container span').style.display = 'none';
            }
            fr.readAsDataURL(files[0]);
        }
    }

    // --- AVISO SI NO HAY FOTO ---
    document.getElementById('formSubir').addEventListener('submit', function(e) {
        var inputFoto = document.getElementById('fotoInput');
        if (inputFoto.files.length === 0) {
            if (!confirm("⚠️ No has seleccionado foto.\n¿Seguro que quieres guardar solo los datos?")) {
                e.preventDefault();
            }
        }
    });

    // --- MODAL Y AJAX (Crear persona sin recargar) ---
    const modal = document.getElementById('modalPersona');
    const inputName = document.getElementById('newPersonName');

    function abrirModalPersona() {
        modal.style.display = 'flex';
        inputName.value = '';
        inputName.focus();
    }

    function cerrarModalPersona() {
        modal.style.display = 'none';
    }

    function guardarPersona(estado) {
        const nombre = inputName.value.trim();
        if(!nombre) { alert("Escribe un nombre primero"); return; }

        const formData = new FormData();
        formData.append('nombre', nombre);
        formData.append('estado', estado);

        fetch('ajax_guardar_persona.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if(data.status === 'success') {
                cerrarModalPersona();
                
                // Añadir al HTML de opciones base (para los futuros selects que creemos)
                let icon = '';
                if(data.estado === 'Muerto') icon = '💀 ';
                if(data.estado === 'Gentuza') icon = '🐀 ';
                // Actualizar la variable global de opciones
                // Lo añadimos después de la primera opción ("Seleccionar...")
                const nuevaOptionHTML = `<option value="${data.id}">${icon}${data.nombre}</option>`;
                
                // Actualizamos todos los selects existentes
                const selects = document.querySelectorAll('.persona-selector');
                selects.forEach(sel => {
                    const opt = new Option(icon + data.nombre, data.id);
                    sel.add(opt, 1);
                });

                // Seleccionar automáticamente en el primer hueco vacío
                for(let sel of selects) {
                    if(sel.value === "") {
                        sel.value = data.id;
                        sel.style.border = "1px solid #dfff00";
                        break;
                    }
                }
            } else {
                alert(data.message);
            }
        });
    }
</script>

</body>
</html>