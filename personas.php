<?php
require 'auth.php';
require 'conexion.php';

// CONSULTA ORDENADA: 1. Vivos, 2. Muertos, 3. Gentuza, luego Alfabético
$sql = "SELECT * FROM Personas 
        ORDER BY 
        CASE 
            WHEN estado = 'Vivo' THEN 1 
            WHEN estado = 'Muerto' THEN 2 
            WHEN estado = 'Gentuza' THEN 3 
            ELSE 4 
        END ASC, nombre ASC";
$res = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Personas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #0a0e17;
            background-image: linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px; color: #fff; font-family: 'Inter', sans-serif; padding-top: 30px; min-height: 100vh;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 20px;
        }
        .text-neon { color: #dfff00; }
        
        /* TARJETAS PERSONAS */
        .person-card {
            background: rgba(0,0,0,0.4); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 15px;
            display: flex; justify-content: space-between; align-items: center; transition: 0.2s; cursor: pointer;
        }
        .person-card:hover { border-color: #dfff00; background: rgba(223, 255, 0, 0.05); transform: translateY(-2px); }
        
        .status-badge { font-size: 0.8rem; padding: 4px 8px; border-radius: 6px; font-weight: bold; text-transform: uppercase; }
        .st-vivo { color: #dfff00; border: 1px solid #dfff00; background: rgba(223, 255, 0, 0.1); }
        .st-muerto { color: #ff003c; border: 1px solid #ff003c; background: rgba(255, 0, 60, 0.1); }
        .st-gentuza { color: #ffc107; border: 1px solid #ffc107; background: rgba(255, 193, 7, 0.1); }

        /* MODAL */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); z-index: 1000; display: none; justify-content: center; align-items: center;
        }
        .modal-box {
            background: #111; border: 1px solid #dfff00; width: 90%; max-width: 400px; padding: 30px; border-radius: 20px; text-align: center; box-shadow: 0 0 30px rgba(223, 255, 0, 0.2); position: relative;
        }
        .btn-close-modal { position: absolute; top: 15px; right: 20px; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; }
        
        .option-btn {
            display: block; width: 100%; padding: 12px; margin-bottom: 10px; border: 1px solid #333; border-radius: 10px; background: rgba(255,255,255,0.05); color: white; transition: 0.2s; text-align: left;
        }
        .option-btn:hover { background: rgba(255,255,255,0.1); }
        .option-btn.selected { border-color: #dfff00; background: rgba(223, 255, 0, 0.2); color: #dfff00; font-weight: bold; }

        .btn-save { background: #dfff00; color: #000; border: none; width: 100%; padding: 12px; border-radius: 8px; font-weight: 800; margin-top: 15px; }
    </style>
</head>
<body>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="m-0 fw-bold">GESTIÓN PERSONAS <span class="text-neon">///</span></h2>
        <a href="indexk2.php" class="btn btn-outline-light btn-sm">← VOLVER</a>
    </div>

    <div class="glass-panel mb-4">
        <input type="text" id="filterInput" class="form-control bg-dark text-white border-secondary" placeholder="🔍 Buscar nombre...">
    </div>

    <div class="row g-3" id="listaPersonas">
        <?php while($p = $res->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4 item-persona" data-nombre="<?php echo strtolower($p['nombre']); ?>">
                <div class="person-card" onclick="editar(<?php echo $p['id_persona']; ?>, '<?php echo addslashes($p['nombre']); ?>', '<?php echo $p['estado']; ?>')">
                    <span class="fs-5 fw-bold text-white"><?php echo $p['nombre']; ?></span>
                    <?php 
                        if($p['estado'] == 'Vivo') echo '<span class="status-badge st-vivo">VIVO</span>';
                        elseif($p['estado'] == 'Muerto') echo '<span class="status-badge st-muerto">💀 MUERTO</span>';
                        else echo '<span class="status-badge st-gentuza">🐀 GENTUZA</span>';
                    ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <button class="btn-close-modal" onclick="cerrarModal()">&times;</button>
        <h4 class="text-neon mb-4">EDITAR PERSONA</h4>
        
        <input type="hidden" id="editId">
        <div class="mb-3 text-start">
            <label class="small text-secondary fw-bold">NOMBRE</label>
            <input type="text" id="editNombre" class="form-control bg-dark text-white border-secondary">
        </div>

        <div class="text-start mb-3">
            <label class="small text-secondary fw-bold mb-2">ESTADO ACTUAL</label>
            <button type="button" class="option-btn" id="btnVivo" onclick="setEstado('Vivo')">🟢 Vivo</button>
            <button type="button" class="option-btn" id="btnMuerto" onclick="setEstado('Muerto')">💀 Muerto</button>
            <button type="button" class="option-btn" id="btnGentuza" onclick="setEstado('Gentuza')">🐀 Gentuza</button>
        </div>

        <button class="btn-save" onclick="guardarCambios()">GUARDAR CAMBIOS</button>
    </div>
</div>

<script>
    // FILTRO BUSQUEDA INSTANTANEO
    document.getElementById('filterInput').addEventListener('keyup', function() {
        let val = this.value.toLowerCase();
        document.querySelectorAll('.item-persona').forEach(item => {
            let nombre = item.getAttribute('data-nombre');
            item.style.display = nombre.includes(val) ? 'block' : 'none';
        });
    });

    // GESTIÓN MODAL
    let estadoSeleccionado = '';
    const modal = document.getElementById('editModal');

    function editar(id, nombre, estado) {
        document.getElementById('editId').value = id;
        document.getElementById('editNombre').value = nombre;
        setEstado(estado);
        modal.style.display = 'flex';
    }

    function cerrarModal() { modal.style.display = 'none'; }

    function setEstado(estado) {
        estadoSeleccionado = estado;
        // Limpiar clases
        ['btnVivo', 'btnMuerto', 'btnGentuza'].forEach(id => document.getElementById(id).classList.remove('selected'));
        
        // Activar el correcto
        if(estado === 'Vivo') document.getElementById('btnVivo').classList.add('selected');
        if(estado === 'Muerto') document.getElementById('btnMuerto').classList.add('selected');
        if(estado === 'Gentuza') document.getElementById('btnGentuza').classList.add('selected');
    }

    function guardarCambios() {
        const id = document.getElementById('editId').value;
        const nombre = document.getElementById('editNombre').value;
        
        const formData = new FormData();
        formData.append('id_persona', id);
        formData.append('nombre', nombre);
        formData.append('estado', estadoSeleccionado);

        fetch('ajax_editar_persona.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                location.reload(); // Recargamos para ver el nuevo orden
            } else {
                alert("Error al guardar");
            }
        });
    }
</script>

</body>
</html>