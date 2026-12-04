# TecnoStock — Sistema Web de Gestión de Inventario

Aplicación web desarrollada en **PHP 8 (PDO), MySQL, HTML5, CSS3 y JavaScript nativo** (sin frameworks externos) para centralizar el control de catálogo, categorías y movimientos de existencias del emprendimiento **TecnoStock**.



## 1\. Análisis y Requerimientos

### Contexto y Problema

TecnoStock comercializa accesorios tecnológicos y registraba su inventario mediante planillas manuales, lo que generaba códigos SKU duplicados, desfase entre el stock físico y el registrado, y falta de alertas oportunas ante quiebres de stock.



### Alcance y Actor Principal

* **Actor:** Encargado de Inventario (Admin).
* **Alcance:** Sistema web ejecutable en entorno local (XAMPP) orientado a operaciones CRUD completas sobre productos y categorías, control transaccional de entradas/salidas y trazabilidad de auditoría por usuario.



### Requerimientos Funcionales Implementados

1. **Autenticación y Control de Acceso:** Inicio de sesión mediante credenciales registradas y protección de rutas internas con sesiones PHP ($\_SESSION).
2. **Gestión de Categorías:** Registro y listado de categorías evitando nombres duplicados.
3. **CRUD de Productos:** Registro, consulta, búsqueda dinámica (por código, nombre o categoría), edición de atributos y desactivación mediante borrado lógico (estado = 'inactivo').
4. **Control de Movimientos:** Registro de entradas (reposiciones/compras) y salidas (ventas/despachos) con actualización automática e íntegra del stock disponible.
5. **Alertas Visuales:** Indicador visual en interfaz cuando stock\_actual < stock\_minimo.



### Reglas de Negocio Aplicadas

* **Unicidad de SKU:** El código de producto (codigo) es único y no puede repetirse en el catálogo.
* **Validación de Valores:** El precio debe ser estrictamente mayor a 0; el stock actual, stock mínimo y cantidad de movimiento no admiten valores negativos.
* **Trazabilidad:** Todo movimiento registra automáticamente fecha y hora exacta (NOW()), tipo, cantidad, observación, producto afectado y usuario responsable.
* **Regla de Stock Cero:** Se bloquea cualquier salida cuya cantidad supere el stock\_actual disponible.
* **Integridad Referencial (Borrado Lógico):** Los productos no se eliminan físicamente (DELETE), sino que cambian su estado a 'inactivo' para preservar la integridad del historial de movimientos.
* **Atomicidad de Stock:** Toda entrada o salida válida actualiza automáticamente stock\_actual dentro de una transacción PDO (beginTransaction / commit / rollBack).



## 2\. Arquitectura y Base de Datos

El modelo relacional (tecnostock) está normalizado en **4 entidades** conectadas mediante Claves Primarias (PK) y Claves Foráneas (FK):

* **usuario:** id\_usuario (PK), nombre, correo, password, rol.
* **categoria:** id\_categoria (PK), nombre.
* **producto:** id\_producto (PK), codigo (UNIQUE), nombre, descripcion, precio, stock\_actual, stock\_minimo, estado, id\_categoria (FK).
* **movimiento:** id\_movimiento (PK), fecha\_hora, tipo, cantidad, observacion, id\_producto (FK), id\_usuario (FK).



## 3\. Instalación y Ejecución Local

1. Copiar la carpeta del proyecto en D:\\xampp\\htdocs\\tecnostock (o C:\\xampp\\htdocs\\tecnostock).
2. Iniciar los servicios **Apache** y **MySQL** desde el Panel de Control de XAMPP.
3. Abrir http://localhost/phpmyadmin/, crear una base de datos llamada **tecnostock** e importar el archivo **tecnostock.sql** incluido en este repositorio.
4. Verificar los parámetros de conexión en conexion.php (por defecto: host localhost, usuario root, contraseña vacía "").
5. Acceder desde el navegador a http://localhost/tecnostock/.

### Credenciales de Acceso de Prueba

* **Correo:** admin@tecnostock.cl
* **Contraseña:** 123456



## 4\. Pruebas y Calidad del Software (QA)

|ID|Caso de Prueba|Tipo|Entrada / Acción|Resultado Esperado|Estado|
|-|-|-|-|-|-|
|**CP-01**|Inicio de sesión inválido|Error|Correo válido + clave incorrecta (999999)|Bloqueo de acceso y alerta de credenciales inválidas.|Aprobado|
|**CP-02**|Protección de rutas privadas|Seguridad|Acceso directo a dashboard.php sin sesión|Redirección inmediata a index.php.|Aprobado|
|**CP-03**|Registro de producto válido|Flujo Normal|Código COM-001, precio 69990, stock 3, mín. 5|Registro exitoso en MySQL y visualización en catálogo.|Aprobado|
|**CP-04**|Bloqueo de código duplicado|Error|Intentar registrar un producto con código CAB-001|Validación backend rechaza la inserción y notifica duplicidad.|Aprobado|
|**CP-05**|Alerta de stock bajo|Límite|Producto con stock\_actual < stock\_minimo (ej. 4 < 5)|Fila resaltada en rojo con etiqueta STOCK BAJO.|Aprobado|
|**CP-06**|Entrada de inventario|Flujo Normal|Registrar +5 unidades en COM-001|Historial guarda el registro y stock sube automáticamente a 8.|Aprobado|
|**CP-07**|Regla de stock cero|Límite / Error|Intentar salida de 50 unidades cuando hay 8 disponibles|Operación bloqueada por stock insuficiente; inventario intacto.|Aprobado|
|**CP-08**|Borrado lógico de producto|Flujo Normal|Presionar botón Desactivar en un producto|Cambia estado = 'inactivo', desaparece del catálogo activo y conserva historial.|Aprobado|



