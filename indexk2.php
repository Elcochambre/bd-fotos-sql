<?php
session_start();
if (!isset($_SESSION['usuario_validado']) || $_SESSION['usuario_validado'] !== true) {
    header("Location: indexk.php");
    exit();
}

require 'conexion.php';

// --- GESTIÓN DE PARÁMETROS DE ORDENACIÓN ---
$busqueda = isset($_GET['q']) ? $_GET['q'] : '';
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'carpeta';
$orden = isset($_GET['sort']) ? $_GET['sort'] : 'fecha';
$dir = isset($_GET['dir']) ? $_GET['dir'] : 'DESC';

// Función para crear enlaces de ordenación en la tabla
function linkOrden($columna, $texto, $ordenActual, $dirActual, $q, $filtro) {
    $nuevoDir = ($ordenActual == $columna && $dirActual == 'DESC') ? 'ASC' : 'DESC';
    $icono = '';
    if ($ordenActual == $columna) {
        $icono = ($dirActual == 'DESC') ? ' ⬇️' : ' ⬆️';
    }
    $claseColor = ($ordenActual == $columna) ? 'text-neon' : 'text-white';
    return "<a href='?q=".urlencode($q)."&filtro=".urlencode($filtro)."&sort=$columna&dir=$nuevoDir' class='text-decoration-none $claseColor fw-bold'>$texto$icono</a>";
}

$mostrar_resultados = false;

if (isset($_GET['q'])) {
    $mostrar_resultados = true;
    $b = $conn->real_escape_string($busqueda);
    
    // 1. CONSTRUIR FILTROS
    $condicion_where = "1=1";

    if (!empty($busqueda)) {
        if ($filtro == 'carpeta') {
            $condicion_where .= " AND f.nombre_carpeta LIKE '%$b%'";
        } elseif ($filtro == 'dvd') { 
            $condicion_where .= " AND f.dvd = '$b'";
        } elseif ($filtro == 'ubicacion') {
            $condicion_where .= " AND f.ubicacion LIKE '%$b%'";
        } elseif ($filtro == 'persona') {
            $condicion_where .= " AND p.nombre LIKE '%$b%'";
        } elseif ($filtro == 'fecha') {
            if (strpos($b, '-') !== false) { // Rango
                $partes = explode('-', $b);
                $inicio = trim($partes[0]); $fin = trim($partes[1]);    
                if (strpos($inicio, '/') !== false) {
                    $dtStart = DateTime::createFromFormat('m/Y', $inicio);
                    $s = $dtStart ? $dtStart->format('Y-m-01') : $inicio; 
                    $dtEnd = DateTime::createFromFormat('m/Y', $fin);
                    $e = $dtEnd ? $dtEnd->format('Y-m-t') : $fin;     
                } else {
                    $s = $inicio . "-01-01"; $e = $fin . "-12-31";
                }
                $condicion_where .= " AND f.fecha BETWEEN '$s' AND '$e'";
            } elseif (strpos($b, '/') !== false) { // Mes/Año
                $dt = DateTime::createFromFormat('m/Y', $b);
                if ($dt) { $ym = $dt->format('Y-m'); $condicion_where .= " AND f.fecha LIKE '$ym%'"; }
            } else { // Año
                $condicion_where .= " AND f.fecha LIKE '$b%'"; 
            }
        }
    }

    // 2. ORDENACIÓN SQL
    $sql_order = "f.fecha DESC";
    $dir_sql = ($dir === 'ASC') ? 'ASC' : 'DESC';
    if ($orden == 'dvd') {
        // Truco para ordenar números correctamente
        $sql_order = "CAST(f.dvd AS UNSIGNED) $dir_sql, f.dvd $dir_sql"; 
    } elseif ($orden == 'fecha') {
        $sql_order = "f.fecha $dir_sql";
    } elseif ($orden == 'carpeta') {
        $sql_order = "f.nombre_carpeta $dir_sql";
    }

    // 3. CONSULTA MAESTRA (Subquery para traer todas las personas de la foto encontrada)
    $sql = "SELECT f.*, 
            GROUP_CONCAT(CONCAT(p.nombre, ':', p.estado) SEPARATOR '||') as personas_info 
            FROM Fotos f 
            LEFT JOIN Fotos_Personas fp ON f.id_foto = fp.id_foto 
            LEFT JOIN Personas p ON fp.id_persona = p.id_persona 
            WHERE f.id_foto IN (
                SELECT f.id_foto 
                FROM Fotos f 
                LEFT JOIN Fotos_Personas fp ON f.id_foto = fp.id_foto 
                LEFT JOIN Personas p ON fp.id_persona = p.id_persona 
                WHERE $condicion_where
            )
            GROUP BY f.id_foto 
            ORDER BY $sql_order 
            LIMIT 50";

    $resultado = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Base de Datos Fotos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #0a0e17;
            background-image: linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px; color: #fff; font-family: 'Inter', sans-serif; padding-top: 30px; 
            min-height: 100vh; display: flex; flex-direction: column;
        }
        .container { flex: 1; }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 20px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5); margin-bottom: 30px;
        }
        .text-neon { color: #dfff00 !important; } 
        .btn-neon { background: #dfff00; color: #0a0e17; font-weight: 700; border: none; border-radius: 10px; transition: 0.3s; }
        .btn-neon:hover { background: #eaff4d; box-shadow: 0 0 15px rgba(223, 255, 0, 0.4); }
        .btn-outline-neon { border: 1px solid #dfff00; color: #dfff00; font-weight: 600; border-radius: 10px; background: transparent; transition: 0.3s; }
        .btn-outline-neon:hover { background: #dfff00; color: #000; }
        
        .form-control, .form-select { background-color: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 255, 255, 0.1); color: #fff; border-radius: 10px; }
        .form-control:focus, .form-select:focus { background-color: rgba(0, 0, 0, 0.5); border-color: #dfff00; box-shadow: 0 0 0 2px rgba(223, 255, 0, 0.2); color: #fff; }
        
        /* ESTILOS TABLA (Escritorio) */
        .table-custom { --bs-table-bg: transparent; color: #ccc; border-collapse: separate; border-spacing: 0 5px; }
        .table-custom th { border-bottom: 1px solid rgba(255,255,255,0.2); color: #aaa; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; padding: 15px; }
        .table-custom td { border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; padding: 15px; }
        .thumb { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 2px solid rgba(255,255,255,0.1); }
        .table-custom tbody tr { transition: all 0.2s ease; border: 1px solid transparent; }
        .table-custom tbody tr:hover {
            background-color: rgba(223, 255, 0, 0.05) !important; box-shadow: 0 0 15px rgba(223, 255, 0, 0.15) inset; border: 1px solid rgba(223, 255, 0, 0.4); cursor: pointer; position: relative; z-index: 10;
        }
        .table-custom tbody tr:hover td:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; border-left: 1px solid rgba(223, 255, 0, 0.4); }
        .table-custom tbody tr:hover td:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; border-right: 1px solid rgba(223, 255, 0, 0.4); }
        .table-custom tbody tr:hover td { border-top: 1px solid rgba(223, 255, 0, 0.4); border-bottom: 1px solid rgba(223, 255, 0, 0.4); }

        /* ESTILOS COMUNES */
        .badge-vivo { background: rgba(223, 255, 0, 0.1); color: #dfff00; border: 1px solid rgba(223, 255, 0, 0.3); padding: 4px 8px; }
        .badge-dvd { background: #dfff00; color: #000; font-weight: bold; padding: 5px 10px; border-radius: 5px; display: inline-block; font-size: 0.9rem; box-shadow: 0 0 10px rgba(223, 255, 0, 0.3); }
        @keyframes pulse-red { 0% { text-shadow: 0 0 0 rgba(255, 0, 60, 0.4); } 50% { text-shadow: 0 0 10px rgba(255, 0, 60, 0.8); transform: scale(1.1); } 100% { text-shadow: 0 0 0 rgba(255, 0, 60, 0.4); } }
        .icon-alert { font-size: 1.5rem; animation: pulse-red 2s infinite; margin-left: 5px; }
        .link-carpeta { text-decoration: none; color: white; transition: 0.3s; display: block; }
        .link-carpeta:hover { color: #dfff00; padding-left: 5px; }
        .personas-container { display: flex; flex-wrap: wrap; gap: 5px; max-width: 350px; }

        /* === ESTILOS TARJETA MÓVIL === */
        .card-resultado {
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(223, 255, 0, 0.2);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .card-resultado:hover {
            border-color: #dfff00;
            box-shadow: 0 0 20px rgba(223, 255, 0, 0.2);
            transform: translateY(-2px);
        }
        .card-header-mobile {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .card-thumb {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 15px;
        }
        .card-title-mobile {
            font-size: 1.4rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 10px;
            display: block;
            text-decoration: none;
        }
        .card-data-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            color: #ccc;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 pt-2 gap-3">
        <h2 class="m-0 text-center text-md-start">BASE DE DATOS FOTOS <span class="text-neon">///</span> LUIS CARRILLO</h2>
        <div class="d-flex gap-2 flex-wrap justify-content-center">
            <a href="personas.php" class="btn btn-outline-neon" title="Gestionar Personas">👥 PERSONAS</a>
            
            <a href="subir_foto.php" class="btn btn-neon px-4">+ SUBIR</a>
            <a href="logout.php" class="btn btn-outline-neon">SALIR</a>
        </div>
    </div>

    <div class="glass-panel">
        <form method="get" class="row g-3">
            <div class="col-12 col-md-3">
                <select name="filtro" class="form-select" id="filtroSelect">
                    <option value="carpeta" <?php if($filtro=='carpeta') echo 'selected'; ?>>Por Carpeta</option>
                    <option value="dvd" <?php if($filtro=='dvd') echo 'selected'; ?>>Por Nº DVD (Exacto)</option>
                    <option value="fecha" <?php if($filtro=='fecha') echo 'selected'; ?>>Por Fecha</option>
                    <option value="ubicacion" <?php if($filtro=='ubicacion') echo 'selected'; ?>>Por Localización</option>
                    <option value="persona" <?php if($filtro=='persona') echo 'selected'; ?>>Por Persona</option>
                </select>
            </div>
            <div class="col-12 col-md-7">
                <input type="text" name="q" id="searchInput" class="form-control" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-neon w-100">BUSCAR</button>
                <a href="indexk2.php" class="btn btn-outline-danger d-flex align-items-center justify-content-center px-3" title="Limpiar Búsqueda">✖</a>
            </div>
        </form>
    </div>

    <?php if ($mostrar_resultados): ?>
        
        <div class="glass-panel p-0 overflow-hidden d-none d-md-block">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Muestra</th>
                            <th><?php echo linkOrden('dvd', 'DVD', $orden, $dir, $busqueda, $filtro); ?></th>
                            <th><?php echo linkOrden('carpeta', 'EVENTO / CARPETA', $orden, $dir, $busqueda, $filtro); ?></th>
                            <th>Localización</th>
                            <th><?php echo linkOrden('fecha', 'FECHA', $orden, $dir, $busqueda, $filtro); ?></th>
                            <th>Personas</th>
                            <th class="text-end">Aviso</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado && $resultado->num_rows > 0): ?>
                            <?php while($row = $resultado->fetch_assoc()): ?>
                                <?php 
                                    $personas_str = $row['personas_info'];
                                    $vivos = []; $hay_muerto = false; $hay_rata = false;
                                    if($personas_str) {
                                        $pares = explode('||', $personas_str);
                                        foreach($pares as $par) {
                                            $d = explode(':', $par);
                                            if(count($d) == 2) {
                                                if ($d[1] == 'Muerto') $hay_muerto = true;
                                                elseif ($d[1] == 'Gentuza') $hay_rata = true;
                                                elseif ($d[1] == 'Vivo') $vivos[] = $d[0];
                                            }
                                        }
                                    }
                                ?>
                                <tr onclick="window.location='ver_detalle.php?id=<?php echo $row['id_foto']; ?>'">
                                    <td class="text-center">
                                        <?php if($row['foto_muestra']): ?>
                                            <img src="data:image/jpeg;base64,<?php echo base64_encode($row['foto_muestra']); ?>" class="thumb">
                                        <?php else: ?>
                                            <span class="text-muted small">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge-dvd"><?php echo $row['dvd']; ?></span></td>
                                    <td><a href="ver_detalle.php?id=<?php echo $row['id_foto']; ?>" class="link-carpeta fs-5 fw-bold">📁 <?php echo $row['nombre_carpeta']; ?></a></td>
                                    <td>📍 <?php echo $row['ubicacion']; ?></td>
                                    <td>📅 <?php echo date("d/m/Y", strtotime($row['fecha'])); ?></td>
                                    <td>
                                        <div class="personas-container">
                                            <?php foreach($vivos as $p): ?><span class="badge badge-vivo"><?php echo $p; ?></span><?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if($hay_muerto): ?><span class="icon-alert" title="Contiene Fallecidos">💀</span><?php endif; ?>
                                        <?php if($hay_rata): ?><span class="icon-alert" title="Contiene Gentuza">🐀</span><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center p-5 text-muted">Sin resultados</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-md-none">
            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <?php $resultado->data_seek(0); // Reiniciar puntero ?>
                <?php while($row = $resultado->fetch_assoc()): ?>
                    <?php 
                        // Re-procesar personas para vista móvil
                        $personas_str = $row['personas_info'];
                        $vivos = []; $hay_muerto = false; $hay_rata = false;
                        if($personas_str) {
                            $pares = explode('||', $personas_str);
                            foreach($pares as $par) {
                                $d = explode(':', $par);
                                if(count($d) == 2) {
                                    if ($d[1] == 'Muerto') $hay_muerto = true;
                                    elseif ($d[1] == 'Gentuza') $hay_rata = true;
                                    elseif ($d[1] == 'Vivo') $vivos[] = $d[0];
                                }
                            }
                        }
                    ?>
                    <div class="glass-panel card-resultado" onclick="window.location='ver_detalle.php?id=<?php echo $row['id_foto']; ?>'">
                        
                        <div class="card-header-mobile">
                            <span class="badge-dvd">DVD <?php echo $row['dvd']; ?></span>
                            <div>
                                <?php if($hay_muerto): ?><span class="icon-alert" title="Contiene Fallecidos">💀</span><?php endif; ?>
                                <?php if($hay_rata): ?><span class="icon-alert" title="Contiene Gentuza">🐀</span><?php endif; ?>
                            </div>
                        </div>

                        <?php if($row['foto_muestra']): ?>
                            <img src="data:image/jpeg;base64,<?php echo base64_encode($row['foto_muestra']); ?>" class="card-thumb">
                        <?php endif; ?>

                        <span class="card-title-mobile text-neon">📁 <?php echo $row['nombre_carpeta']; ?></span>

                        <div class="card-data-row">
                            <span>📍 <?php echo $row['ubicacion'] ? $row['ubicacion'] : 'Sin ubicación'; ?></span>
                        </div>
                        <div class="card-data-row">
                            <span>📅 <?php echo date("d/m/Y", strtotime($row['fecha'])); ?></span>
                        </div>

                        <?php if(count($vivos) > 0): ?>
                            <div class="mt-3 pt-3 border-top border-secondary">
                                <small class="text-muted d-block mb-2">Personas:</small>
                                <div class="personas-container">
                                    <?php foreach($vivos as $p): ?><span class="badge badge-vivo"><?php echo $p; ?></span><?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="glass-panel text-center p-5 text-muted">Sin resultados</div>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</div>

<footer class="mt-auto py-4 text-center border-top border-secondary text-secondary" style="background: rgba(0,0,0,0.2);">
    <small>
        DATABASE K2 /// LUIS CARRILLO &copy; <?php echo date('Y'); ?> <br>
        <a href="https://pepinocochambre.es" class="text-neon text-decoration-none fw-bold" target="_blank">www.pepinocochambre.es</a>
    </small>
</footer>

<script>
    const filtro = document.getElementById('filtroSelect');
    const input = document.getElementById('searchInput');
    function actualizarPlaceholder() {
        const val = filtro.value;
        if (val === 'fecha') input.placeholder = "Ej: 2005 (Año), 05/2005 (Mes/Año)...";
        else if (val === 'dvd') input.placeholder = "Ej: 5 (Busca el número exacto)";
        else input.placeholder = "Escribe para buscar...";
    }
    filtro.addEventListener('change', actualizarPlaceholder);
    actualizarPlaceholder();
</script>
</body>
</html>