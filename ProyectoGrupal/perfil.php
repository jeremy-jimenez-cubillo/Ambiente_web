<?php
    require_once "conexion.php";
    require_once "funciones.php";
    if (!isset($_SESSION["idCliente"])) {
        header("Location: inicioSesion.php");
        exit;
    }

    $idCliente = $_SESSION["idCliente"];
    $mensaje = "";
    $tipoMensaje = "danger";

    if (isset($_POST["cerrarSesion"])) {
        unset($_SESSION["idCliente"]);
        session_regenerate_id(true);
        header("Location: inicioSesion.php");
        exit;
    }

    try {
       $consulta = $conexion->prepare(
            "SELECT nombreCliente, correo,
            telefono, contrasena FROM Clientes
            WHERE idCliente = ?"
        );
        $consulta->bind_param("i", $idCliente);
        $consulta->execute();
        $cliente = $consulta->get_result()->fetch_assoc();
    } catch (mysqli_sql_exception $e) {
        exit(t("p_e_consulta"));
    }

    if (!$cliente) {
        unset($_SESSION["idCliente"]);
        header("Location: inicioSesion.php");
        exit;
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        try {
            if (isset($_POST["cambio"])) {
                $nombre = trim($_POST["nombre"] ?? "");
                $correo = strtolower(trim($_POST["correo"] ?? ""));
                $telefono = trim($_POST["telefono"] ?? "");

                if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $mensaje = t("e_correo");
                } elseif (!preg_match('/^\+?[0-9]{8,15}$/', $telefono)) {
                    $mensaje = t("e_tel");
                } elseif (longitudTexto($nombre) <= 3 || longitudTexto($nombre) > 100) { $mensaje = t("p_e_nombre");} 
                else {

                    $consulta = $conexion->prepare(
                        "SELECT idCliente FROM Clientes
                        WHERE correo = ? AND idCliente != ?"
                    );
                    $consulta->bind_param("si", $correo, $idCliente);
                    $consulta->execute();
                    $resultado = $consulta->get_result();
                    if ($resultado->num_rows > 0) {
                        $mensaje = t("e_dup_correo");

                    } else {
                        $consulta = $conexion->prepare(
                            "UPDATE Clientes SET
                            nombreCliente = ?,
                            correo = ?,
                            telefono = ?
                            WHERE idCliente = ?"
                        );
                        $consulta->bind_param("sssi", $nombre, $correo, $telefono, $idCliente);
                        $consulta->execute();
                        $cliente["nombreCliente"] = $nombre;
                        $cliente["correo"] = $correo;
                        $cliente["telefono"] = $telefono;
                        $mensaje = t("p_ok_datos");
                        $tipoMensaje = "success";
                    }
                }
            } elseif (isset($_POST["cambiarContrasena"])) {
                $actual = $_POST["contrasenaActual"] ?? "";
                $nueva = $_POST["contrasenaNueva"] ?? "";
                $confirmar = $_POST["confirmarContrasena"] ?? "";

                if (!password_verify($actual, $cliente["contrasena"] ?? "")) {
                    $mensaje = t("p_e_actual");
                } elseif (longitudTexto($nueva) < 8 || longitudTexto($nueva) > 20 || strlen($nueva) > 72) {
                    $mensaje = t("p_e_nueva");
                } elseif ($nueva !== $confirmar) {
                    $mensaje = t("e_pass_match");
                } else {
                    $contrasenaHash = password_hash( $nueva, PASSWORD_DEFAULT);
                    $consulta = $conexion->prepare(
                        "UPDATE Clientes SET contrasena = ?
                        WHERE idCliente = ?"
                    );
                    $consulta->bind_param("si", $contrasenaHash, $idCliente);
                    $consulta->execute();
                    $mensaje = t("p_ok_pass");
                    $tipoMensaje = "success";
                }
            }
            elseif (isset($_POST["anadirTarjeta"])) {
                $error = anadirTarjeta(
                    $conexion,
                    $idCliente,
                    trim($_POST["titular"] ?? ""),
                    trim($_POST["numero"] ?? ""),
                    $_POST["vencimiento"] ?? ""
                );

                if ($error == "") {
                    $mensaje = "Tarjeta guardada correctamente";
                    $tipoMensaje = "success";
                } else {
                    $mensaje = $error;
                }
            }

        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $mensaje = t("p_e_dup");
            } else {
                $mensaje = t("p_e_guardar");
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
        </header>
    
        <main>
            <div class="container-lg inicioSe">
                <div class="text-bg-light p-3 border container-lg inicioSe2"> <br>
                    <h2 class="text-center titulo"><?php echo t("p_titulo"); ?></h2> <br>
                        <?php if ($mensaje != "") { ?>
                            <div class="alert alert-<?php echo $tipoMensaje; ?>" role="alert">
                                <?php echo htmlspecialchars($mensaje); ?>
                            </div> <?php } ?>
                        <div class="p-4 mb-1 bg-light-subtle text-light-emphasis border rounded-4 border-black bordes"><br>
                            <h4 class="text-left h4Perfil"><?php echo t("p_datos"); ?></h4> <br>
                            <form method="post">
                            <input type="hidden" id="cambio" name="cambio" value="cambio">
                                <div class="row row-cols-2">
                                    <div class="mb-3 row">
                                    <label for="nombre" class="col-sm-3 col-form-label"> <?php echo t("l_nombre_completo"); ?> </label> 
                                    <div class="col-lg-9 text-center">
                                        <input type="text" id="nombre" name="nombre"
                                        value="<?php echo htmlspecialchars($cliente['nombreCliente']); ?>"
                                        class="form-control" maxlength="100" required>
                                    </div>
                                                                        
                                    </div>
                                     <div class="mb-3 row">
                                        <label for="correo" class="col-sm-3 col-form-label"> <?php echo t("l_correo_elec_c"); ?> </label>
                                        <div class="col-lg-9 text-center">
                                        <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($cliente['correo'] ?? ''); ?>" class="form-control" required>
                                        </div>
                                    </div>
                

                                    <div class="mb-3 row">
                                        <label for="telefono" class="col-sm-3 col-form-label"> <?php echo t("l_telefono"); ?> </label> 
                                        <div class="col-lg-5 text-center">
                                            <input type="text" id="telefono" name="telefono" value="<?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?>"
                                            class="form-control" required>
                                        </div>
                                        <div class="col-3">
                                            <span id="contrasenaCantidad" class="form-text" style="font-size: smaller;">
                                            </span>
                                        </div>
                                    </div>
  
                                </div> <br>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button class="btn btn-dark rounded-4 mb-3" type="submit"><?php echo t("p_guardar"); ?></button>
                                </div>
                            </form>
                        </div>
                    <br>

                        <div class="p-4 mb-1 bg-light-subtle text-light-emphasis border rounded-4 border-black bordes"><br>
                        <h4 class="text-left h4Perfil"><?php echo t("p_cambiar_h"); ?></h4> <br>
                        <form method="post">
                            <input type="hidden" name="cambiarContrasena" value="cambiar">
                            <div class="mb-3 row">
                                <label for="contrasenaActual" class="col-sm-3 col-form-label">
                                    <?php echo t("p_actual"); ?>
                                </label>
                                <div class="col-lg-5">
                                    <input type="password" id="contrasenaActual"
                                        name="contrasenaActual"
                                        class="form-control" required>
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label for="contrasenaNueva" class="col-sm-3 col-form-label">
                                    <?php echo t("p_nueva"); ?>
                                </label>
                                <div class="col-lg-5">
                                    <input type="password" id="contrasenaNueva"
                                        name="contrasenaNueva"
                                        class="form-control"
                                        minlength="8" maxlength="20" required>
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label for="confirmarContrasena" class="col-sm-3 col-form-label"> <?php echo t("p_confirmar"); ?> </label>
                                <div class="col-lg-5">
                                    <input type="password" id="confirmarContrasena" name="confirmarContrasena" class="form-control" minlength="8" maxlength="20" required>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button class="btn btn-dark rounded-4 mb-3" type="submit"> <?php echo t("p_cambiar_b"); ?> </button>
                            </div>
                        </form>
                    </div>
                    <br>
                    <div class="p-4 mb-1 bg-light-subtle text-light-emphasis border rounded-4 border-black bordes"><br>
                                        <h4 class="text-left h4Perfil"><?php echo t("p_rentas"); ?></h4> <br>
                                        <table class="table">
                                            <thead>
                                                <tr><th scope="col" ><?php echo t("p_reciente"); ?></th><th scope="col"><?php echo t("p_cat"); ?></th><th scope="col"><?php echo t("p_retiro"); ?></th><th scope="col"><?php echo t("p_estado"); ?></th></tr>
                                            </thead>
                                            <tbody>
                                                <?php autosRentados($conexion, $_SESSION["idCliente"])?>
                                            </tbody>
                                        </table>
                                </div>
                            <br>
                     <div class="p-4 mb-1 bg-light-subtle text-light-emphasis border rounded-4 border-black bordes"><br>
                    <h4 class="text-left h4Perfil"><?php echo t("p_pago"); ?></h4> <br>

                    <table class="table">
                        <tbody>
                            <?php tarjetasGuardadas($conexion, $idCliente); ?>
                        </tbody>
                    </table>

                    <form method="post">
                        <input type="hidden" name="anadirTarjeta" value="tarjeta">

                        <div class="mb-3 row">
                            <label for="titular" class="col-sm-3 col-form-label">Nombre del titular</label>
                            <div class="col-lg-5">
                                <input type="text" id="titular" name="titular" class="form-control" maxlength="100" required>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="numero" class="col-sm-3 col-form-label">Número de tarjeta</label>
                            <div class="col-lg-5">
                                <input type="text" id="numero" name="numero" class="form-control" maxlength="19" required>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="vencimiento" class="col-sm-3 col-form-label">Vencimiento</label>
                            <div class="col-lg-5">
                                <input type="month" id="vencimiento" name="vencimiento" class="form-control" required>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button class="btn btn-dark rounded-4 mb-3" type="submit">Añadir tarjeta</button>
                        </div>
                    </form>
                </div>
                    </div>
                    <form method="post" class="text-center mt-4">
                        <button class="btn btn-dark rounded-4" type="submit" name="cerrarSesion" value="cerrar"> <?php echo t("p_cerrar"); ?> </button>
                    </form>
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
