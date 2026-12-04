<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}

require_once 'conexion.php';

// 1. BORRADO LÓGICO (Desactivar producto sin usar DELETE)
if (isset($_GET['desactivar'])) {
    $id_desactivar = intval($_GET['desactivar']);
    try {
        $stmt = $conexion->prepare("UPDATE producto SET estado = 'inactivo' WHERE id_producto = :id");
        $stmt->bindParam(':id', $id_desactivar, PDO::PARAM_INT);
        $stmt->execute();
        echo "<script>alert('Producto desactivado del catálogo activo.'); window.location.href='productos.php';</script>";
        exit();
    } catch (PDOException $e) {
        echo "<script>alert('Error al desactivar: " . $e->getMessage() . "');</script>";
    }
}

// 2. CARGAR DATOS SI SE PRESIONÓ "EDITAR"
$producto_editar = null;
if (isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    $stmt = $conexion->prepare("SELECT * FROM producto WHERE id_producto = :id AND estado = 'activo'");
    $stmt->bindParam(':id', $id_editar, PDO::PARAM_INT);
    $stmt->execute();
    $producto_editar = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 3. PROCESAR FORMULARIO (CREAR O ACTUALIZAR)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_producto  = isset($_POST['id_producto']) ? intval($_POST['id_producto']) : 0;
    $codigo       = trim($_POST['codigo']);
    $nombre       = trim($_POST['nombre']);
    $descripcion  = trim($_POST['descripcion']);
    $precio       = intval($_POST['precio']);
    $stock_actual = intval($_POST['stock_actual']);
    $stock_minimo = intval($_POST['stock_minimo']);
    $id_categoria = intval($_POST['id_categoria']);

    // Validaciones en Backend (PHP)
    if (empty($codigo) || empty($nombre) || $id_categoria <= 0) {
        echo "<script>alert('Completa todos los campos obligatorios.');</script>";
    } elseif ($precio <= 0 || $stock_actual < 0 || $stock_minimo < 0) {
        echo "<script>alert('El precio debe ser mayor a 0 y los stocks no pueden ser negativos.');</script>";
    } else {
        try {
            // Validar código duplicado (excluyendo el mismo producto si estamos editando)
            $verificar = $conexion->prepare("SELECT COUNT(*) FROM producto WHERE codigo = :codigo AND id_producto != :id");
            $verificar->bindParam(':codigo', $codigo);
            $verificar->bindParam(':id', $id_producto, PDO::PARAM_INT);
            $verificar->execute();

            if ($verificar->fetchColumn() > 0) {
                echo "<script>alert('Error: Ya existe otro producto registrado con el código $codigo.');</script>";
            } else {
                if ($id_producto > 0) {
                    // ACTUALIZAR PRODUCTO EXISTENTE
                    $sql = "UPDATE producto SET 
                            codigo = :codigo, 
                            nombre = :nombre, 
                            descripcion = :descripcion, 
                            precio = :precio, 
                            stock_actual = :stock_actual, 
                            stock_minimo = :stock_minimo, 
                            id_categoria = :id_categoria 
                            WHERE id_producto = :id";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bindParam(':id', $id_producto, PDO::PARAM_INT);
                    $mensaje = "Producto actualizado correctamente.";
                } else {
                    // INSERTAR NUEVO PRODUCTO
                    $sql = "INSERT INTO producto (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) 
                            VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, 'activo', :id_categoria)";
                    $stmt = $conexion->prepare($sql);
                    $mensaje = "Producto registrado con éxito.";
                }

                $stmt->bindParam(':codigo', $codigo);
                $stmt->bindParam(':nombre', $nombre);
                $stmt->bindParam(':descripcion', $descripcion);
                $stmt->bindParam(':precio', $precio, PDO::PARAM_INT);
                $stmt->bindParam(':stock_actual', $stock_actual, PDO::PARAM_INT);
                $stmt->bindParam(':stock_minimo', $stock_minimo, PDO::PARAM_INT);
                $stmt->bindParam(':id_categoria', $id_categoria, PDO::PARAM_INT);
                $stmt->execute();

                echo "<script>alert('$mensaje'); window.location.href='productos.php';</script>";
                exit();
            }
        } catch (PDOException $e) {
            echo "<script>alert('Error en base de datos: " . $e->getMessage() . "');</script>";
        }
    }
}

// 4. OBTENER CATEGORÍAS PARA EL SELECT
$categorias = $conexion->query("SELECT * FROM categoria ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

// 5. BUSCADOR Y LISTADO DE PRODUCTOS ACTIVOS
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
if ($busqueda !== '') {
    $sql_prod = "SELECT p.*, c.nombre AS nombre_categoria 
                 FROM producto p 
                 INNER JOIN categoria c ON p.id_categoria = c.id_categoria 
                 WHERE p.estado = 'activo' 
                 AND (p.nombre LIKE :busq OR p.codigo LIKE :busq OR c.nombre LIKE :busq)
                 ORDER BY p.id_producto DESC";
    $stmt_prod = $conexion->prepare($sql_prod);
    $param_busq = "%$busqueda%";
    $stmt_prod->bindParam(':busq', $param_busq);
    $stmt_prod->execute();
} else {
    $sql_prod = "SELECT p.*, c.nombre AS nombre_categoria 
                 FROM producto p 
                 INNER JOIN categoria c ON p.id_categoria = c.id_categoria 
                 WHERE p.estado = 'activo' 
                 ORDER BY p.id_producto DESC";
    $stmt_prod = $conexion->query($sql_prod);
}
$productos = $stmt_prod->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - TecnoStock</title>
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
        .tarjeta-form { background: rgba(0, 0, 0, 0.35); padding: 25px; border-radius: 15px; border: 2px solid #0ef; box-shadow: 0 0 20px rgba(0, 238, 255, 0.15); width: 370px; flex-shrink: 0; }
        .tarjeta-tabla { background: rgba(0, 0, 0, 0.35); padding: 25px; border-radius: 15px; border: 2px solid #0ef; box-shadow: 0 0 20px rgba(0, 238, 255, 0.15); flex: 1; min-width: 600px; overflow-x: auto; }
        
        h3.titulo-seccion { font-size: 20px; margin-bottom: 20px; color: #0ef; text-shadow: 0 0 8px rgba(0, 238, 255, 0.4); }

        /* Inputs y selects */
        .grupo-form { margin-bottom: 14px; }
        .grupo-form label { display: block; margin-bottom: 5px; color: #ccc; font-size: 14px; }
        .grupo-form input, .grupo-form select, .grupo-form textarea { width: 100%; padding: 10px 12px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(0, 238, 255, 0.4); border-radius: 8px; color: #fff; font-size: 14px; outline: none; transition: 0.3s; }
        .grupo-form select option { background: #081b29; color: #fff; }
        .grupo-form input:focus, .grupo-form select:focus, .grupo-form textarea:focus { border-color: #0ef; box-shadow: 0 0 10px rgba(0, 238, 255, 0.4); }
        .fila-doble { display: flex; gap: 10px; }
        .fila-doble .grupo-form { flex: 1; }

        /* Botones */
        .btn-neon { width: 100%; padding: 12px; background: #0ef; color: #081b29; font-size: 15px; font-weight: 600; border-radius: 30px; transition: 0.3s; box-shadow: 0 0 12px #0ef; border: 2px solid #0ef; cursor: pointer; margin-top: 5px; }
        .btn-neon:hover { background: transparent; color: #0ef; box-shadow: 0 0 20px #0ef; }
        .btn-cancelar { display: block; text-align: center; margin-top: 10px; color: #ff4d4d; text-decoration: none; font-size: 14px; }

        /* Buscador */
        .barra-busqueda { display: flex; gap: 10px; margin-bottom: 20px; }
        .barra-busqueda input { flex: 1; padding: 10px 15px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(0, 238, 255, 0.4); border-radius: 25px; color: #fff; outline: none; }
        .barra-busqueda button { padding: 10px 20px; background: #0ef; color: #081b29; border: none; border-radius: 25px; font-weight: 600; cursor: pointer; }
        .barra-busqueda a { padding: 10px 15px; border: 1px solid #0ef; color: #0ef; border-radius: 25px; text-decoration: none; font-size: 14px; display: flex; align-items: center; }

        /* Tabla y Alerta de Stock Mínimo */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid rgba(0, 238, 255, 0.2); font-size: 14px; }
        th { color: #0ef; font-weight: 600; text-transform: uppercase; font-size: 13px; }
        tr:hover { background: rgba(0, 238, 255, 0.05); }
        
        /* Alerta visual en rojo cuando stock_actual <= stock_minimo */
        tr.stock-critico { background: rgba(255, 45, 85, 0.22) !important; border-left: 4px solid #ff2d55; }
        .badge-alerta { background: #ff2d55; color: #fff; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; display: inline-block; margin-left: 5px; box-shadow: 0 0 8px #ff2d55; }

        /* Acciones en tabla */
        .btn-accion { padding: 5px 10px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600; display: inline-block; margin-right: 4px; }
        .btn-editar { border: 1px solid #0ef; color: #0ef; }
        .btn-editar:hover { background: #0ef; color: #081b29; }
        .btn-eliminar { border: 1px solid #ff4d4d; color: #ff4d4d; }
        .btn-eliminar:hover { background: #ff4d4d; color: #fff; }
    </style>
</head>
<body>

    <div class="navbar">
        <h3>TecnoStock</h3>
        <div class="nav-links">
            <a href="dashboard.php">Inicio</a>
            <a href="categorias.php">Categorías</a>
            <a href="productos.php" class="activo">Productos</a>
            <a href="movimientos.php">Movimientos</a>
        </div>
        <a href="logout.php" class="btn-salir">Cerrar Sesión</a>
    </div>

    <div class="contenedor">
        <!-- FORMULARIO DE REGISTRO / EDICIÓN -->
        <div class="tarjeta-form">
            <h3 class="titulo-seccion">
                <?php echo $producto_editar ? 'Editar Producto' : 'Registrar Producto'; ?>
            </h3>

            <form action="productos.php" method="POST" onsubmit="return validarProducto()">
                <input type="hidden" name="id_producto" value="<?php echo $producto_editar ? $producto_editar['id_producto'] : 0; ?>">

                <div class="grupo-form">
                    <label for="codigo">Código SKU *</label>
                    <input type="text" id="codigo" name="codigo" placeholder="Ej: TEC-001" required
                           value="<?php echo $producto_editar ? htmlspecialchars($producto_editar['codigo']) : ''; ?>">
                </div>

                <div class="grupo-form">
                    <label for="nombre">Nombre del Producto *</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Ej: Mouse Logitech G203" required
                           value="<?php echo $producto_editar ? htmlspecialchars($producto_editar['nombre']) : ''; ?>">
                </div>

                <div class="grupo-form">
                    <label for="id_categoria">Categoría *</label>
                    <select id="id_categoria" name="id_categoria" required>
                        <option value="">Selecciona una categoría...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id_categoria']; ?>"
                                <?php if ($producto_editar && $producto_editar['id_categoria'] == $cat['id_categoria']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($cat['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grupo-form">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="2" placeholder="Detalles técnicos..."><?php echo $producto_editar ? htmlspecialchars($producto_editar['descripcion']) : ''; ?></textarea>
                </div>

                <div class="grupo-form">
                    <label for="precio">Precio (CLP) *</label>
                    <input type="number" id="precio" name="precio" min="1" placeholder="Ej: 25990" required
                           value="<?php echo $producto_editar ? $producto_editar['precio'] : ''; ?>">
                </div>

                <div class="fila-doble">
                    <div class="grupo-form">
                        <label for="stock_actual">Stock Actual *</label>
                        <input type="number" id="stock_actual" name="stock_actual" min="0" required
                               value="<?php echo $producto_editar ? $producto_editar['stock_actual'] : '0'; ?>">
                    </div>
                    <div class="grupo-form">
                        <label for="stock_minimo">Stock Mínimo *</label>
                        <input type="number" id="stock_minimo" name="stock_minimo" min="0" required
                               value="<?php echo $producto_editar ? $producto_editar['stock_minimo'] : '5'; ?>">
                    </div>
                </div>

                <button type="submit" class="btn-neon">
                    <?php echo $producto_editar ? 'Guardar Cambios' : 'Registrar Producto'; ?>
                </button>

                <?php if ($producto_editar): ?>
                    <a href="productos.php" class="btn-cancelar">Cancelar Edición</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- CATÁLOGO Y BUSCADOR -->
        <div class="tarjeta-tabla">
            <h3 class="titulo-seccion">Catálogo de Productos Activos</h3>

            <form action="productos.php" method="GET" class="barra-busqueda">
                <input type="text" name="buscar" placeholder="Buscar por código, nombre o categoría..." value="<?php echo htmlspecialchars($busqueda); ?>">
                <button type="submit">Buscar</button>
                <?php if ($busqueda !== ''): ?>
                    <a href="productos.php">Limpiar</a>
                <?php endif; ?>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Mín.</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($productos) > 0): ?>
                        <?php foreach ($productos as $prod): ?>
                            <?php $es_critico = ($prod['stock_actual'] < $prod['stock_minimo']); ?>
                            <tr class="<?php echo $es_critico ? 'stock-critico' : ''; ?>">
                                <td><strong><?php echo htmlspecialchars($prod['codigo']); ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($prod['nombre']); ?>
                                    <?php if ($es_critico): ?>
                                        <span class="badge-alerta">STOCK BAJO</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($prod['nombre_categoria']); ?></td>
                                <td>$<?php echo number_format($prod['precio'], 0, ',', '.'); ?></td>
                                <td><strong><?php echo $prod['stock_actual']; ?></strong></td>
                                <td><?php echo $prod['stock_minimo']; ?></td>
                                <td>
                                    <a href="productos.php?editar=<?php echo $prod['id_producto']; ?>" class="btn-accion btn-editar">Editar</a>
                                    <a href="productos.php?desactivar=<?php echo $prod['id_producto']; ?>" 
                                       class="btn-accion btn-eliminar"
                                       onclick="return confirm('¿Seguro que deseas desactivar este producto del catálogo?');">Desactivar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #888; padding: 20px;">
                                No se encontraron productos activos.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function validarProducto() {
            const codigo = document.getElementById('codigo').value.trim();
            const nombre = document.getElementById('nombre').value.trim();
            const precio = parseInt(document.getElementById('precio').value);
            const stockActual = parseInt(document.getElementById('stock_actual').value);
            const stockMinimo = parseInt(document.getElementById('stock_minimo').value);

            if (codigo === '' || nombre === '') {
                alert('El código y el nombre del producto son obligatorios.');
                return false;
            }
            if (isNaN(precio) || precio <= 0) {
                alert('El precio debe ser un número mayor a 0.');
                return false;
            }
            if (isNaN(stockActual) || stockActual < 0 || isNaN(stockMinimo) || stockMinimo < 0) {
                alert('Las cantidades de stock no pueden ser negativas.');
                return false;
            }
            return true;
        }
    </script>

</body>
</html>