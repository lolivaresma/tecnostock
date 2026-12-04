<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}

require_once 'conexion.php';

// 1. PROCESAR REGISTRO DE MOVIMIENTO (ENTRADA O SALIDA)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_producto = intval($_POST['id_producto']);
    $tipo        = trim($_POST['tipo']);
    $cantidad    = intval($_POST['cantidad']);
    $observacion = trim($_POST['observacion']);
    $id_usuario  = intval($_SESSION['id_usuario']);

    // Validaciones básicas en Backend
    if ($id_producto <= 0 || ($tipo !== 'entrada' && $tipo !== 'salida')) {
        echo "<script>alert('Selecciona un producto y un tipo de movimiento válido.');</script>";
    } elseif ($cantidad <= 0) {
        echo "<script>alert('La cantidad debe ser mayor a 0.');</script>";
    } else {
        try {
            // Consultar el stock actual del producto seleccionado
            $stmt_stock = $conexion->prepare("SELECT nombre, stock_actual FROM producto WHERE id_producto = :id AND estado = 'activo'");
            $stmt_stock->bindParam(':id', $id_producto, PDO::PARAM_INT);
            $stmt_stock->execute();
            $producto = $stmt_stock->fetch(PDO::FETCH_ASSOC);

            if (!$producto) {
                echo "<script>alert('El producto seleccionado no está disponible.');</script>";
            } elseif ($tipo === 'salida' && $cantidad > $producto['stock_actual']) {
                // REGLA DE STOCK CERO: Bloquear salida mayor al stock disponible
                echo "<script>alert('Stock insuficiente. Stock disponible de " . addslashes($producto['nombre']) . ": " . $producto['stock_actual'] . " unidades.');</script>";
            } else {
                // Iniciar transacción para asegurar integridad entre movimiento y producto
                $conexion->beginTransaction();

                // A) Insertar registro en la tabla movimiento
                $sql_mov = "INSERT INTO movimiento (fecha_hora, tipo, cantidad, observacion, id_producto, id_usuario) 
                            VALUES (NOW(), :tipo, :cantidad, :observacion, :id_producto, :id_usuario)";
                $stmt_mov = $conexion->prepare($sql_mov);
                $stmt_mov->bindParam(':tipo', $tipo);
                $stmt_mov->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                $stmt_mov->bindParam(':observacion', $observacion);
                $stmt_mov->bindParam(':id_producto', $id_producto, PDO::PARAM_INT);
                $stmt_mov->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
                $stmt_mov->execute();

                // B) Calcular y actualizar nuevo stock en la tabla producto
                $nuevo_stock = ($tipo === 'entrada') 
                    ? ($producto['stock_actual'] + $cantidad) 
                    : ($producto['stock_actual'] - $cantidad);

                $sql_upd = "UPDATE producto SET stock_actual = :nuevo_stock WHERE id_producto = :id_producto";
                $stmt_upd = $conexion->prepare($sql_upd);
                $stmt_upd->bindParam(':nuevo_stock', $nuevo_stock, PDO::PARAM_INT);
                $stmt_upd->bindParam(':id_producto', $id_producto, PDO::PARAM_INT);
                $stmt_upd->execute();

                // Confirmar ambos cambios en la base de datos
                $conexion->commit();

                echo "<script>alert('Movimiento registrado y stock actualizado correctamente.'); window.location.href='movimientos.php';</script>";
                exit();
            }
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            echo "<script>alert('Error al procesar el movimiento: " . $e->getMessage() . "');</script>";
        }
    }
}

// 2. OBTENER PRODUCTOS ACTIVOS PARA EL SELECT
$productos = $conexion->query("SELECT id_producto, codigo, nombre, stock_actual FROM producto WHERE estado = 'activo' ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

// 3. CONSULTAR HISTORIAL DE MOVIMIENTOS CON JOIN A PRODUCTO Y USUARIO
$sql_historial = "SELECT m.*, p.codigo, p.nombre AS nombre_producto, u.nombre AS nombre_usuario 
                  FROM movimiento m 
                  INNER JOIN producto p ON m.id_producto = p.id_producto 
                  INNER JOIN usuario u ON m.id_usuario = u.id_usuario 
                  ORDER BY m.fecha_hora DESC, m.id_movimiento DESC";
$movimientos = $conexion->query($sql_historial)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movimientos - TecnoStock</title>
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

        /* Layout principal */
        .contenedor { padding: 40px 25px; max-width: 1350px; margin: 0 auto; display: flex; gap: 30px; align-items: flex-start; flex-wrap: wrap; }
        .tarjeta-form { background: rgba(0, 0, 0, 0.35); padding: 25px; border-radius: 15px; border: 2px solid #0ef; box-shadow: 0 0 20px rgba(0, 238, 255, 0.15); width: 380px; flex-shrink: 0; }
        .tarjeta-tabla { background: rgba(0, 0, 0, 0.35); padding: 25px; border-radius: 15px; border: 2px solid #0ef; box-shadow: 0 0 20px rgba(0, 238, 255, 0.15); flex: 1; min-width: 600px; overflow-x: auto; }

        h3.titulo-seccion { font-size: 20px; margin-bottom: 20px; color: #0ef; text-shadow: 0 0 8px rgba(0, 238, 255, 0.4); }

        /* Formulario */
        .grupo-form { margin-bottom: 16px; }
        .grupo-form label { display: block; margin-bottom: 6px; color: #ccc; font-size: 14px; }
        .grupo-form input, .grupo-form select, .grupo-form textarea { width: 100%; padding: 11px 12px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(0, 238, 255, 0.4); border-radius: 8px; color: #fff; font-size: 14px; outline: none; transition: 0.3s; }
        .grupo-form select option { background: #081b29; color: #fff; }
        .grupo-form input:focus, .grupo-form select:focus, .grupo-form textarea:focus { border-color: #0ef; box-shadow: 0 0 10px rgba(0, 238, 255, 0.4); }

        .btn-neon { width: 100%; padding: 12px; background: #0ef; color: #081b29; font-size: 15px; font-weight: 600; border-radius: 30px; transition: 0.3s; box-shadow: 0 0 12px #0ef; border: 2px solid #0ef; cursor: pointer; margin-top: 5px; }
        .btn-neon:hover { background: transparent; color: #0ef; box-shadow: 0 0 20px #0ef; }

        /* Tabla y Badges de tipo */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid rgba(0, 238, 255, 0.2); font-size: 14px; }
        th { color: #0ef; font-weight: 600; text-transform: uppercase; font-size: 13px; }
        tr:hover { background: rgba(0, 238, 255, 0.05); }

        .badge-entrada { background: rgba(0, 230, 118, 0.15); color: #00e676; border: 1px solid #00e676; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .badge-salida { background: rgba(255, 45, 85, 0.15); color: #ff2d55; border: 1px solid #ff2d55; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
    </style>
</head>
<body>

    <div class="navbar">
        <h3>TecnoStock</h3>
        <div class="nav-links">
            <a href="dashboard.php">Inicio</a>
            <a href="categorias.php">Categorías</a>
            <a href="productos.php">Productos</a>
            <a href="movimientos.php" class="activo">Movimientos</a>
        </div>
        <a href="logout.php" class="btn-salir">Cerrar Sesión</a>
    </div>

    <div class="contenedor">
        <!-- FORMULARIO DE MOVIMIENTO -->
        <div class="tarjeta-form">
            <h3 class="titulo-seccion">Registrar Movimiento</h3>

            <form action="movimientos.php" method="POST" onsubmit="return validarMovimiento()">
                <div class="grupo-form">
                    <label for="id_producto">Producto *</label>
                    <select id="id_producto" name="id_producto" required>
                        <option value="">Selecciona un producto...</option>
                        <?php foreach ($productos as $prod): ?>
                            <option value="<?php echo $prod['id_producto']; ?>">
                                [<?php echo htmlspecialchars($prod['codigo']); ?>] <?php echo htmlspecialchars($prod['nombre']); ?> (Stock: <?php echo $prod['stock_actual']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grupo-form">
                    <label for="tipo">Tipo de Operación *</label>
                    <select id="tipo" name="tipo" required>
                        <option value="entrada">Entrada (Compra / Reposición +)</option>
                        <option value="salida">Salida (Venta / Despacho -)</option>
                    </select>
                </div>

                <div class="grupo-form">
                    <label for="cantidad">Cantidad *</label>
                    <input type="number" id="cantidad" name="cantidad" min="1" placeholder="Ej: 5" required>
                </div>

                <div class="grupo-form">
                    <label for="observacion">Observación / Motivo</label>
                    <textarea id="observacion" name="observacion" rows="3" placeholder="Ej: Factura proveedor #402 o Venta mostrador..."></textarea>
                </div>

                <button type="submit" class="btn-neon">Confirmar Movimiento</button>
            </form>
        </div>

        <!-- HISTORIAL DE MOVIMIENTOS -->
        <div class="tarjeta-tabla">
            <h3 class="titulo-seccion">Historial de Movimientos</h3>

            <table>
                <thead>
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Tipo</th>
                        <th>Producto</th>
                        <th>Cant.</th>
                        <th>Observación</th>
                        <th>Responsable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($movimientos) > 0): ?>
                        <?php foreach ($movimientos as $mov): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($mov['fecha_hora'])); ?></td>
                                <td>
                                    <?php if ($mov['tipo'] === 'entrada'): ?>
                                        <span class="badge-entrada">+ Entrada</span>
                                    <?php else: ?>
                                        <span class="badge-salida">- Salida</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong>[<?php echo htmlspecialchars($mov['codigo']); ?>]</strong> <?php echo htmlspecialchars($mov['nombre_producto']); ?></td>
                                <td><strong><?php echo $mov['cantidad']; ?></strong></td>
                                <td><?php echo htmlspecialchars($mov['observacion'] ?: 'Sin observación'); ?></td>
                                <td><?php echo htmlspecialchars($mov['nombre_usuario']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #888; padding: 20px;">
                                Aún no hay movimientos registrados en el historial.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function validarMovimiento() {
            const producto = document.getElementById('id_producto').value;
            const cantidad = parseInt(document.getElementById('cantidad').value);

            if (producto === '') {
                alert('Debes seleccionar un producto del listado.');
                return false;
            }
            if (isNaN(cantidad) || cantidad <= 0) {
                alert('La cantidad a mover debe ser mayor a 0.');
                return false;
            }
            return true;
        }
    </script>

</body>
</html>