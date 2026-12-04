<?php
// Configuración de la base de datos
$servidor = "localhost"; // Tu servidor local
$usuario = "root";       // En XAMPP, el usuario por defecto siempre es 'root'
$password = "";          // En XAMPP, la contraseña por defecto viene vacía
$base_datos = "tecnostock"; // El nombre exacto de la base de datos que creaste

try {
    // Creamos la conexión usando PDO
    $conexion = new PDO("mysql:host=$servidor;dbname=$base_datos;charset=utf8", $usuario, $password);
    
    // Configuramos PDO para que nos lance alertas si hay errores
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Mensaje de éxito para probar que funciona
    //echo "¡Conexión exitosa a la base de datos TecnoStock!";
    
} catch(PDOException $error) {
    // Si hay un error, el sistema no colapsa, solo nos avisa qué falló
    echo "Fallo la conexión: " . $error->getMessage();
}
?>