<?php
    require_once "conexion.php";
    require_once "funciones.php";
    if (isset($_SESSION["idCliente"])) {
        header("Location: perfil.php");
        exit;
    }

    $mensaje = "";
    $tipoMensaje = "danger";
    $correo = "";
    if (isset($_SESSION["mensajeRegistro"])) {

        $mensaje = $_SESSION["mensajeRegistro"];
        $tipoMensaje = "success";
        unset($_SESSION["mensajeRegistro"]);
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $correo = strtolower(trim($_POST["correo"] ?? ""));
        $contrasena = $_POST["contrasena"] ?? "";
        $tipoMensaje = "danger";
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $contrasena == "") {
            $mensaje = t("login_e_datos");
        } else {

            try {
                $consulta = $conexion->prepare(
                    "SELECT idCliente, contrasena
                    FROM Clientes WHERE correo = ?"
                );
                $consulta->bind_param("s", $correo);
                $consulta->execute();
                $resultado = $consulta->get_result();
                $cliente = $resultado->fetch_assoc();

                if ($cliente && !empty($cliente["contrasena"]) &&
                    password_verify($contrasena, $cliente["contrasena"])) {
                    session_regenerate_id(true); //////////////////////////////////////
                    $_SESSION["idCliente"] = $cliente["idCliente"];
                    header("Location: categorias.php");
                    exit;

                } else {

                    $mensaje = t("login_e_cred");
                }

            } catch (mysqli_sql_exception $e) {
                $mensaje = t("login_e_sis");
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
                    <h2 class="text-center titulo"><?php echo t("login_titulo"); ?></h2> <br>
                        <?php if ($mensaje != "") { ?>
                            <div class="alert alert-<?php echo $tipoMensaje; ?>" role="alert">
                                <?php echo htmlspecialchars($mensaje); ?> </div> <?php } ?>
                        <div class="border-bottom">
                            <form method="post">
                                <div class="mb-3 text-center">
                                    <label for="correo" class="form-label">
                                        <div class="col-lg-30 text-center">
                                            <input type="email" id="correo" name="correo" class="form-control" placeholder="<?php echo t('ph_login_correo'); ?>" required>
                                        </div>
                                    </label> 
                                </div>
                                <div class="col-auto text-center mx-auto">
                                <label for="contrasena" class="form-label">
                                        <input type="password" id="contrasena" name="contrasena" class="form-control" placeholder="<?php echo t('ph_login_pass'); ?>" required>
                                </label> 
                                </div> <br>
                                <div class="d-grid gap-2 col-2 mx-auto">
                                    <button class="btn btn-dark rounded-4" type="submit"><?php echo t("btn_login"); ?></button>
                                </div> 
                            </form>
                        </div>
                    <br>
                    <div class="container-sm text-center">
                        <div class="row">
                            <div class="col">
                                <p><?php echo t("login_nuevo"); ?> <a href="registro.php"> <?php echo t("login_registrar"); ?></a></p>
                            </div>
                        </div>
                    </div>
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
