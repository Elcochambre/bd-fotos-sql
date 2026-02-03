<?php
session_start();

// 1. REVISIÓN DE SESIÓN
// Si el usuario ya tiene la llave (está logueado), lo mandamos al Buscador Nuevo (K2)
if (isset($_SESSION['usuario_validado']) && $_SESSION['usuario_validado'] === true) {
    header("Location: indexk2.php");
    exit();
}

// 2. CARGAMOS LA CONTRASEÑA MAESTRA
require_once __DIR__ . '/../boveda_segura/credenciales.php';

$error = '';

// 3. PROCESAMOS EL FORMULARIO SI SE HA ENVIADO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pass_escrita = $_POST['password'];
    
    // Comparamos contraseña
    if ($pass_escrita === WEB_PASSWORD) {
        $_SESSION['usuario_validado'] = true;
        header("Location: indexk2.php"); // <--- Redirección al buscador K2
        exit();
    } else {
        $error = "Credenciales incorrectas.";
    }
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hey Cochambre</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        /* FONDO CON CUADRÍCULA */
        body {
            background-color: #0a0e17;
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }

        /* TARJETA DE LOGIN GLASSMORPHISM */
        .glass-login {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 2.5rem;
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }

        /* LOGO SUPERIOR */
        .login-logo {
            width: 60px;
            height: 60px;
            background: #dfff00; /* Amarillo neón */
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 24px;
            color: #0a0e17;
        }

        h2 { font-weight: 700; color: #fff; margin-bottom: 0.5rem; }
        p.text-muted { color: rgba(255,255,255,0.6) !important; font-size: 0.9rem; margin-bottom: 2rem; }

        .form-label {
            color: rgba(255,255,255,0.7);
            font-size: 0.85rem;
            font-weight: 600;
            text-align: left;
            display: block;
            margin-bottom: 0.4rem;
        }
        .form-control {
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            color: #fff;
            font-size: 0.95rem;
        }
        .form-control:focus {
            background-color: rgba(255, 255, 255, 0.08);
            border-color: #dfff00;
            box-shadow: 0 0 0 3px rgba(223, 255, 0, 0.2);
        }

        .btn-neon {
            background: #dfff00;
            color: #0a0e17;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            padding: 0.8rem;
            width: 100%;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .btn-neon:hover {
            background: #eaff4d;
            box-shadow: 0 0 15px rgba(223, 255, 0, 0.4);
        }
        .alert-danger {
            background: rgba(220, 53, 69, 0.15);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #ff6b6b;
            font-size: 0.9rem;
            border-radius: 10px;
        }
    </style>
</head>
<body>

    <div class="glass-login">
        <div class="login-logo">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" class="bi bi-soundwave" viewBox="0 0 16 16">
              <path fill-rule="evenodd" d="M8.5 2a.5.5 0 0 1 .5.5v11a.5.5 0 0 1-1 0v-11a.5.5 0 0 1 .5-.5zm-2 2a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 .5-.5zm4 0a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 .5-.5zm-6 1.5A.5.5 0 0 1 5 6v4a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm8 0a.5.5 0 0 1 .5.5v4a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm-10 1a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0V8a.5.5 0 0 1 .5-.5zm12 0a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0V8a.5.5 0 0 1 .5-.5z"/>
            </svg>
        </div>

        <h2>Ali Holi!</h2>
        <p class="text-muted">Si estás aquí, ya sabes que poner</p>

        <?php if($error): ?>
            <div class="alert alert-danger p-2 mb-3"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3 text-start">
                <label class="form-label">Correo</label>
                <input type="text" name="email_fake" class="form-control" placeholder="Enter your email">
            </div>

            <div class="mb-4 text-start">
                <label class="form-label">Contraseña</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••••••" required>
            </div>

            <button type="submit" class="btn btn-neon">Pa'dentro</button>
        </form>
    </div>

</body>
</html>