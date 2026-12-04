<?php
// Iniciamos la sesión para poder guardar los datos del usuario
session_start();

// Llamamos al archivo que nos conecta a la base de datos
require_once 'conexion.php';

// Verificamos si los datos llegaron a través del método POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = trim($_POST["correo"]);
    $password = trim($_POST["password"]);

    try {
        // Preparamos la consulta SQL para buscar al usuario
        $consulta = $conexion->prepare("SELECT * FROM usuario WHERE correo = :correo AND password = :password");
        $consulta->bindParam(':correo', $correo);
        $consulta->bindParam(':password', $password);
        $consulta->execute();

        // Obtenemos los datos si hay una coincidencia
        $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            // Credenciales correctas: guardamos las variables de sesión
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['rol'] = $usuario['rol'];
            
            // Mensaje de éxito temporal para comprobar que funciona
            //echo "<h2>¡Acceso concedido! Bienvenido al sistema, " . $_SESSION['nombre'] . ".</h2>";
            // Redirigir al panel de control en lugar de mostrar texto
            header("Location: dashboard.php");
            exit();
            
        } else {
            // Credenciales incorrectas: alerta en pantalla y devolvemos al index
            echo "<script>alert('Correo o contraseña incorrectos'); window.location.href='index.php';</script>";
        }
    } catch(PDOException $e) {
        echo "Error en el sistema: " . $e->getMessage();
    }
}
?>