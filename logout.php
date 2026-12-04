<?php
session_start();
session_destroy(); // Destruye todas las variables de sesión activas
header("Location: index.php"); // Redirige al formulario de login
exit();
?>