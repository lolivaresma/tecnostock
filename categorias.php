<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}

require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST["nombre"]);

    if (empty($nombre)) {
        echo "<script>alert('El nombre de la categoría no puede estar vacío.');</script>";
    } else {
        try {
            $verificar = $conexion->prepare("SELECT COUNT(*) FROM categoria WHERE nombre = :nombre");
            $verificar->bindParam(':nombre', $nombre);
            $verificar->execute();

            if ($verificar->fetchColumn() > 0) {
                echo "<script>alert('Esa categoría ya está registrada.');</script>";
            } else {
                $insertar = $conexion->prepare("INSERT INTO categoria (nombre) VALUES (:nombre)");
                $insertar->bindParam(':nombre', $nombre);
                $insertar->execute();
                echo "<script>alert('Categoría registrada con éxito.'); window.location.href='categorias.php';</script>";
                exit();
            }
        } catch (PDOException $e) {
            echo "<script>alert('Error al guardar: " . $e->getMessage() . "');</script>";
        }
    }
}

$consulta = $conexion->query("SELECT * FROM categoria ORDER BY id_categoria ASC");
$categorias = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías - TecnoStock</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #081b29; color: #fff; min-height: 100vh; }

        .navbar { background: rgba(0, 0, 0, 0.2); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0ef; box-shadow: 0 0 15px rgba(0, 238, 255, 0.2); flex-wrap: wrap; gap: 15px; }
        .navbar h3 { font-size: 24px; color: #fff; text-transform: uppercase; letter-spacing: 1px; }
        .nav-links { display: flex; gap: 25px; align-items: center; }
        .nav-links a { color: #fff; text-decoration: none; font-weight: 500; font-size: 16px; transition: 0.3s; }
        .nav-links a:hover, .nav-links a.activo { color: #0ef; text-shadow: 0 0 10px #0ef; }
        .btn-salir { color: #0ef; text-decoration: none; font-weight: 600; font-size: 16px; border: 2px solid #0ef; padding: 8px 20px; border-radius: 20px; transition: 0.3s; }
        .btn-salir:hover { background: #0ef; color: #081b29; box-shadow: 0 0 15px #0ef; }

        .contenedor { padding: 50px 20px; max-width: 1000px; margin: 0 auto; display: flex; gap: 30px; flex-wrap: wrap; }
        .tarjeta { background: rgba(0, 0, 0, 0.35); padding: 30px; border-radius: 15px; border: 2px solid #0ef; box-shadow: 0 0 20px rgba(0, 238, 255, 0.15); flex: 1; min-width: 320px; }
        .tarjeta h3 { font-size: 22px; margin-bottom: 20px; color: #0ef; text-shadow: 0 0 8px rgba(0, 238, 255, 0.4); }

        .grupo-form { margin-bottom: 20px; }
        .grupo-form label { display: block; margin-bottom: 8px; color: #ccc; font-size: 15px; }
        .grupo-form input { width: 100%; padding: 12px 15px; background: rgba(255, 255, 255, 0.05); border: 2px solid rgba(0, 238, 255, 0.4); border-radius: 8px; color: #fff; font-size: 15px; outline: none; transition: 0.3s; }
        .grupo-form input:focus { border-color: #0ef; box-shadow: 0 0 10px rgba(0, 238, 255, 0.4); }

        .btn-neon { width: 100%; padding: 12px; background: #0ef; color: #081b29; font-size: 16px; font-weight: 600; border-radius: 30px; transition: 0.3s; box-shadow: 0 0 15px #0ef; border: 2px solid #0ef; cursor: pointer; }
        .btn-neon:hover { background: transparent; color: #0ef; box-shadow: 0 0 25px #0ef; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(0, 238, 255, 0.2); }
        th { color: #0ef; font-weight: 600; text-transform: uppercase; font-size: 14px; }
        tr:hover { background: rgba(0, 238, 255, 0.05); }
    </style>
</head>
<body>

    <div class="navbar">
        <h3>TecnoStock</h3>
        <div class="nav-links">
            <a href="dashboard.php">Inicio</a>
            <a href="categorias.php" class="activo">Categorías</a>
            <a href="productos.php">Productos</a>
            <a href="movimientos.php">Movimientos</a>
        </div>
        <a href="logout.php" class="btn-salir">Cerrar Sesión</a>
    </div>

    <div class="contenedor">
        <div class="tarjeta">
            <h3>Nueva Categoría</h3>
            <form action="categorias.php" method="POST" onsubmit="return validarCategoria()">
                <div class="grupo-form">
                    <label for="nombre">Nombre de la Categoría</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Ej: Periféricos, Componentes..." required>
                </div>
                <button type="submit" class="btn-neon">Guardar Categoría</button>
            </form>
        </div>

        <div class="tarjeta">
            <h3>Categorías Registradas</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($categorias) > 0): ?>
                        <?php foreach ($categorias as $cat): ?>
                            <tr>
                                <td><?php echo $cat['id_categoria']; ?></td>
                                <td><?php echo htmlspecialchars($cat['nombre']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" style="color: #888;">No hay categorías registradas aún.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function validarCategoria() {
            const nombre = document.getElementById('nombre').value.trim();
            if (nombre === '') {
                alert('Por favor, escribe un nombre válido para la categoría.');
                return false;
            }
            return true;
        }
    </script>

</body>
</html>