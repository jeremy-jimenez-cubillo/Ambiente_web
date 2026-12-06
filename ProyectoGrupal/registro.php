<?php
    require_once "conexion.php";
    require_once "funciones.php";
    function fechaValida($fecha) {
    $resultado = DateTime::createFromFormat("Y-m-d", $fecha);
    return $resultado && $resultado->format("Y-m-d") == $fecha;
    }
    if (isset($_SESSION["idCliente"])) {
        header("Location: perfil.php");
        exit;
    }
    $categorias = $conexion->query("SELECT idCategoriasClientes, descripcionCategoria FROM CategoriasClientes");
    $mensaje = "";
    $tipoMensaje = "danger";
    $nombre = "";
    $apellido = "";
    $correo = "";
    $telefono = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $correo = strtolower(trim($_POST["correo"] ?? ""));
        $telefono = trim($_POST["telefono"] ?? "");
        $contrasena = $_POST["contrasena"] ?? "";
        $contrasena2 = $_POST["contrasena2"] ?? "";
        $identificacion = trim($_POST["identificacion"] ?? "");
        $fechaNacimiento = $_POST["fechaNacimiento"] ?? "";
        $numeroLicencia = trim($_POST["numeroLicencia"] ?? "");
        $vencimientoLicencia = $_POST["vencimientoLicencia"] ?? "";
        $idCategoria = (int) ($_POST["idCategoriasClientes"] ?? 0);
        $nombreCompleto = $nombre . " " . $apellido;
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 100) {
            $mensaje = "Digite un correo válido.";
        } elseif (!preg_match('/^\+?[0-9]{8,15}$/', $telefono)) {
            $mensaje = "Digite un teléfono de 8 a 15 números, sin espacios.";
        } elseif (longitudTexto($nombre) <= 3 || $apellido == "" || longitudTexto($nombreCompleto) > 100) {
            $mensaje = "Digite un nombre y apellido válidos.";
        } elseif (longitudTexto($contrasena) < 8 || longitudTexto($contrasena) > 20 || strlen($contrasena) > 72) {
            $mensaje = "La contraseña debe tener entre 8 y 20 caracteres.";
        } elseif ($contrasena !== $contrasena2) {
            $mensaje = "Las contraseñas no coinciden.";
        } elseif ($identificacion == "" || strlen($identificacion) > 20) {
            $mensaje = "Digite una identificación válida.";
        } elseif (!fechaValida($fechaNacimiento) ||
                $fechaNacimiento >= date("Y-m-d")) {
            $mensaje = "Digite una fecha de nacimiento válida.";
        } elseif ($numeroLicencia == "" || strlen($numeroLicencia) > 30) {
            $mensaje = "Digite un número de licencia válido.";
        } elseif (!fechaValida($vencimientoLicencia) ||
                $vencimientoLicencia < date("Y-m-d")) {
            $mensaje = "La licencia debe estar vigente.";
        } elseif ($idCategoria <= 0) {
            $mensaje = "Seleccione una categoría de cliente."; }
     else {
            try {
            $consulta = $conexion->prepare( "SELECT idCliente FROM Clientes WHERE correo = ? OR identificacion = ?");
            $consulta->bind_param("ss", $correo, $identificacion);
            $consulta->execute();
            $resultado = $consulta->get_result();
            if ($resultado->num_rows > 0) {
                    $mensaje = "El correo ya está registrado o la identificación.";

                } else {
                    $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);
                    $consulta = $conexion->prepare(
                        "INSERT INTO Clientes
                        (nombreCliente, identificacion, correo, telefono,
                        contrasena, fechaNacimiento, numeroLicencia,
                        vencimientoLicencia, idCategoriasClientes)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    $consulta->bind_param("ssssssssi", $nombreCompleto, $identificacion, $correo, $telefono, $contrasenaHash, $fechaNacimiento, $numeroLicencia, $vencimientoLicencia, $idCategoria);
                    $consulta->execute();

                    $_SESSION["mensajeRegistro"] = "Registro exitoso. Ya puede iniciar sesión.";
                    header("Location: inicioSesion.php");
                    exit;
                }

            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) {
                    $mensaje = "El correo ya está registrado.";
                } else {
                    $mensaje = "No se pudo registrar el usuario.";
                }
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="css/styles.css">
        <title>RentaCR</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    </head>

    <body class="bodyIPR">
        <header>
            <?php echo headerNav() ?>
            <div class="imagen">
                
            </div>
        </header>
    
        <main>
            <div class="container-lg inicioSe">
                <div class="text-bg-light p-3 border container-lg inicioSe2"> <br>
                    <h2 class="text-center titulo">Registro Nuevo Usuario</h2> <br>
                        <?php if ($mensaje != "") { ?>
                        <div class="alert alert-<?php echo $tipoMensaje; ?>" role="alert">
                        <?php echo htmlspecialchars($mensaje); ?>
                        </div> <?php } ?>
                        <div class="border-bottom">
                            <form method="post">
                                <input type="hidden" id="registro" name="registro" value="registrar">
                                <div class="container-lg">
                                    <div class="mb-3 row">
                                        <label for="correo" class="col-sm-3 col-form-label"> Correo Electrónico </label>
                                    <div class="col-lg-5 text-center">
                                        <input type="email" id="correo" name="correo" class="form-control" placeholder="Digite su Correo" required>
                                    </div>
                                        <div class="col-3">
                                            <span id="correoAyuda" class="form-text" style="font-size: smaller;">
                                            Debe de ser un correo valido. No previamente usado en el sitio.
                                            </span>
                                        </div>
                                    </div>

                                    <div class="mb-3 row">
                                        <label for="telefono" class="col-sm-3 col-form-label"> Número de Telefono </label> 
                                        <div class="col-lg-5 text-center">
                                            <input type="text" id="telefono" name="telefono" class="form-control" placeholder="Digite su Numero" required>
                                        </div>
                                        <div class="col-3">
                                            <span id="telefonoAyuda" class="form-text" style="font-size: smaller;">
                                            </span>
                                        </div>
                                    </div>

                                    <div class="mb-3 row">
                                        <label for="nombre" class="col-sm-3 col-form-label"> Nombre </label> 
                                        <div class="col-lg-5 text-center">
                                            <input type="text" id="nombre" name="nombre" class="form-control" placeholder="Digite su Nombre" required>
                                        </div>
                                        <div class="col-3">
                                            <span id="nombreAyuda" class="form-text" style="font-size: smaller;">
                                            El nombre debe tener más de 3 caracteres.
                                            </span>
                                        </div>
                                    </div>

                                    <div class="mb-3 row">
                                        <label for="apellido" class="col-sm-3 col-form-label"> Apellido </label> 
                                        <div class="col-lg-5 text-center">
                                            <input type="text" id="apellido" name="apellido" class="form-control" placeholder="Digite su Apellido" required>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                    <label for="identificacion" class="col-sm-3 col-form-label">
                                        Identificación
                                    </label>
                                    <div class="col-lg-5 text-center">
                                        <input type="text" id="identificacion" name="identificacion"
                                            class="form-control" maxlength="20"
                                            placeholder="Digite su identificación" required>
                                    </div>
                                </div>
                                <div class="mb-3 row">
                                    <label for="fechaNacimiento" class="col-sm-3 col-form-label">
                                        Fecha de nacimiento
                                    </label>
                                    <div class="col-lg-5 text-center">
                                        <input type="date" id="fechaNacimiento" name="fechaNacimiento"
                                            class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3 row">
                                    <label for="numeroLicencia" class="col-sm-3 col-form-label">
                                        Número de licencia
                                    </label>
                                    <div class="col-lg-5 text-center">
                                        <input type="text" id="numeroLicencia" name="numeroLicencia"
                                            class="form-control" maxlength="30" required>
                                    </div>
                                </div>

                                <div class="mb-3 row">
                                    <label for="vencimientoLicencia" class="col-sm-3 col-form-label">
                                        Vencimiento de licencia
                                    </label>
                                    <div class="col-lg-5 text-center">
                                        <input type="date" id="vencimientoLicencia"
                                            name="vencimientoLicencia" class="form-control" required>
                                    </div>
                                </div>

                                <div class="mb-3 row">
                                    <label for="idCategoriasClientes" class="col-sm-3 col-form-label"> Categoría del cliente </label>
                                    <div class="col-lg-5 text-center">
                                        <select id="idCategoriasClientes"
                                                name="idCategoriasClientes"
                                                class="form-select" required>
                                            <option value="">Escoja una categorIa</option>
                                            <?php while ($categoria = $categorias->fetch_assoc()) { ?>
                                                <option value="<?php echo $categoria["idCategoriasClientes"]; ?>">
                                                    <?php echo htmlspecialchars($categoria["descripcionCategoria"]); ?>
                                                </option><?php } ?>
                                        </select>
                                    </div>
                                </div>
                                    <div class="mb-3 row">
                                        <label for="contrasena" class="col-sm-3 col-form-label"> Contraseña </label>  
                                        <div class="col-lg-5 text-center">
                                            <input type="password" id="contrasena" name="contrasena" minlength="8" maxlength="20" class="form-control" placeholder="Digite su Contraseña" required>
                                        </div>
                                        <div class="col-3">
                                            <span id="contrasenaCantidad" class="form-text" style="font-size: smaller;">
                                            Debe de ser 8-20 caracteres de largo.
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3 row">
                                        <label for="contrasena2" class="col-sm-3 col-form-label"> Confirmar Contraseña </label>  
                                        <div class="col-lg-5 text-center">
                                            <input type="password" id="contrasena2" name="contrasena2" minlength="8" maxlength="20" class="form-control" placeholder="Confirmar Contraseña" required>
                                        </div>
                                    </div>
                                </div> <br>

                                <div class="d-grid gap-2 col-2 mx-auto">
                                    <button class="btn btn-dark rounded-4" type="submit">Registrar</button>
                                </div>
                            </form>
                        </div>
                    <br>
                
                </div>
            </div>

        </main>


        <footer>
            <?php echo footerPag() ?>
        </footer>

        <script src="script.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    </body>
</html>