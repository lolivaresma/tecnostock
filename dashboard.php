<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TecnoStock</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #081b29; color: #fff; min-height: 100vh; }
        
        /* Barra de navegación neón */
        .navbar { background: rgba(0, 0, 0, 0.2); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0ef; box-shadow: 0 0 15px rgba(0, 238, 255, 0.2); flex-wrap: wrap; gap: 15px; }
        .navbar h3 { font-size: 24px; color: #fff; text-transform: uppercase; letter-spacing: 1px; }
        
        .nav-links { display: flex; gap: 25px; align-items: center; }
        .nav-links a { color: #fff; text-decoration: none; font-weight: 500; font-size: 16px; transition: 0.3s; }
        .nav-links a:hover, .nav-links a.activo { color: #0ef; text-shadow: 0 0 10px #0ef; }

        .btn-salir { color: #0ef; text-decoration: none; font-weight: 600; font-size: 16px; border: 2px solid #0ef; padding: 8px 20px; border-radius: 20px; transition: 0.3s; }
        .btn-salir:hover { background: #0ef; color: #081b29; box-shadow: 0 0 15px #0ef; }

        /* Contenedor central */
        .container { padding: 80px 20px; text-align: center; max-width: 900px; margin: 0 auto; }
        .container h1 { font-size: 48px; margin-bottom: 20px; text-shadow: 0 0 10px rgba(0, 238, 255, 0.5); }
        .container p { font-size: 20px; margin-bottom: 50px; color: #ccc; }
        
        /* Botones de acción principal */
        .acciones { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; }
        .btn-neon { display: inline-block; padding: 15px 35px; background: #0ef; color: #081b29; text-decoration: none; font-size: 18px; font-weight: 600; border-radius: 40px; transition: 0.3s; box-shadow: 0 0 15px #0ef; border: 2px solid #0ef; }
        .btn-neon:hover { box-shadow: 0 0 30px #0ef; transform: scale(1.02); background: transparent; color: #0ef; }

        .btn-neon-secundario { display: inline-block; padding: 15px 35px; background: transparent; color: #0ef; text-decoration: none; font-size: 18px; font-weight: 600; border-radius: 40px; transition: 0.3s; border: 2px solid #0ef; }
        .btn-neon-secundario:hover { background: #0ef; color: #081b29; box-shadow: 0 0 25px #0ef; transform: scale(1.02); }
    </style>
</head>
<body>

    <div class="navbar">
        <h3>TecnoStock</h3>
        <div class="nav-links">
            <a href="dashboard.php" class="activo">Inicio</a>
            <a href="categorias.php">Categorías</a>
            <a href="productos.php">Productos</a>
            <a href="movimientos.php">Movimientos</a>
        </div>
        <a href="logout.php" class="btn-salir">Cerrar Sesión</a>
    </div>

    <div class="container">
        <h1>Panel de Administración</h1>
        <p>Bienvenido, <strong><?php echo htmlspecialchars($_SESSION['nombre']); ?></strong>. Selecciona una acción para gestionar el inventario.</p>
        
        <div class="acciones">
            <a href="productos.php" class="btn-neon">+ Gestionar Productos</a>
            <a href="movimientos.php" class="btn-neon-secundario">Registrar Movimiento</a>
        </div>
    </div>

</body>
</html>