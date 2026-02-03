<?php
session_start();
session_unset();
session_destroy();

// Al salir, volvemos a la pantalla de LOGIN (la reja)
header("Location: indexk.php");
exit();
?>