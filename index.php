<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TecnoStock</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #081b29;
        }

        .wrapper {
            position: relative;
            width: 900px;
            height: 550px;
            background: transparent;
            border: 2px solid #0ef;
            border-radius: 10px;
            box-shadow: 0 0 25px #0ef;
            display: flex;
            overflow: hidden;
        }

        /* Sección Izquierda: Formulario */
        .form-box {
            width: 50%;
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-box h2 {
            font-size: 42px;
            color: #fff;
            text-align: center;
            margin-bottom: 30px;
        }

        .input-box {
            position: relative;
            width: 100%;
            height: 60px;
            margin: 30px 0;
            border-bottom: 2px solid #fff;
        }

        .input-box input {
            width: 100%;
            height: 100%;
            background: transparent;
            border: none;
            outline: none;
            font-size: 18px;
            color: #fff;
            font-weight: 500;
            padding-right: 28px;
        }

        .input-box label {
            position: absolute;
            top: 50%;
            left: 0;
            transform: translateY(-50%);
            font-size: 18px;
            color: #fff;
            pointer-events: none;
            transition: .5s ease;
        }

        .input-box i {
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            font-size: 24px;
            color: #fff;
        }

        /* Animación para que el texto suba al hacer clic o escribir */
        .input-box input:focus ~ label,
        .input-box input:valid ~ label,
        .input-box input:not(:placeholder-shown) ~ label {
            top: -5px;
            font-size: 14px;
            color: #0ef;
        }

        /* Botón de ingreso */
        .btn {
            position: relative;
            width: 100%;
            height: 55px;
            background: #0ef;
            border: none;
            outline: none;
            border-radius: 40px;
            cursor: pointer;
            font-size: 20px;
            color: #081b29;
            font-weight: 600;
            margin-top: 20px;
        }

        .btn:hover {
            box-shadow: 0 0 10px #0ef;
        }

        /* Sección Derecha: Mensaje de Bienvenida */
        .info-text {
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background: linear-gradient(45deg, #081b29, #0ef);
            border-left: 2px solid #0ef;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px;
            text-align: center;
        }

        .info-text h2 {
            font-size: 48px;
            color: #fff;
            line-height: 1.3;
            text-transform: uppercase;
        }

        .info-text p {
            font-size: 20px;
            color: #fff;
            margin-top: 25px;
            line-height: 1.5;
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <div class="form-box">
            <h2>Login</h2>
            <form action="login.php" method="POST">
                <div class="input-box">
                    <input type="email" name="correo" placeholder=" " required>
                    <label>Correo Electrónico</label>
                    <i class='bx bxs-user'></i>
                </div>
                
                <div class="input-box">
                    <input type="password" name="password" placeholder=" " required>
                    <label>Contraseña</label>
                    <i class='bx bxs-lock-alt'></i>
                </div>
                
                <button type="submit" class="btn">Ingresar al Inventario</button>
            </form>
        </div>

        <div class="info-text">
            <h2>¡Bienvenido!</h2>
            <p>Sistema de gestión de inventario de TecnoStock. Ingresa tus credenciales para continuar.</p>
        </div>
    </div>

</body>
</html>