
<?php
require_once "funciones.php";
require_once("conexion.php");

// Consultar los datos del cliente autenticado
$nombreCliente = "";
$correoCliente = "";

if (isset($_SESSION["idCliente"])) {

    $idCliente = $_SESSION["idCliente"];

    $consulta = $conexion->prepare(
        "SELECT nombreCliente, correo FROM Clientes WHERE idCliente = ?"
    );

    $consulta->bind_param("i", $idCliente);
    $consulta->execute();

    $resultadoCliente = $consulta->get_result();

    if ($resultadoCliente->num_rows > 0) {

        $cliente = $resultadoCliente->fetch_assoc();

        $nombreCliente = $cliente["nombreCliente"];
        $correoCliente = $cliente["correo"];
    }
}

// Consultar los vehículos
$sql = "SELECT * FROM Vehiculos ORDER BY idCategoria";
$resultado = $conexion->query($sql);

// Consultar vehículos disponibles
$sqlDisponibles = "SELECT * FROM Vehiculos WHERE estado = 'Disponible'";
$resultadoDisponibles = $conexion->query($sqlDisponibles);

// Consultar las sucursales (una sola por nombre, aunque la tabla tenga filas repetidas)
$sqlSucursales = "SELECT MIN(idSucursal) AS idSucursal, nombreSucursal"
               . " FROM Sucursales GROUP BY nombreSucursal ORDER BY MIN(idSucursal)";
$resultadoSalida = $conexion->query($sqlSucursales);
$resultadoEntrega = $conexion->query($sqlSucursales);

// Sucursal principal de cada fila (para saber en qué sucursal está cada vehículo)
$sucursalPrincipal = array();
$resultadoTodas = $conexion->query(
    "SELECT s.idSucursal, m.principal FROM Sucursales s"
    . " INNER JOIN (SELECT nombreSucursal, MIN(idSucursal) AS principal"
    . " FROM Sucursales GROUP BY nombreSucursal) m"
    . " ON m.nombreSucursal = s.nombreSucursal"
);
while ($filaSucursal = $resultadoTodas->fetch_assoc()) {
    $sucursalPrincipal[$filaSucursal["idSucursal"]] = $filaSucursal["principal"];
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>RentaCR - <?php echo t("ia_h1"); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bodyIPR">

    <header>
        <?php echo headerNav(); ?>
    </header>

    <main class="container text-white mt-5">

        <h1 class="titulo"><?php echo t("ia_h1"); ?></h1>

        <p>
            <?php echo t("ia_intro"); ?>
        </p>

        <!-- Catálogo de vehículos -->
        <section class="container mt-5 inicioSe2 p-4">

            <h2 class="titulo"><?php echo t("ia_catalogo"); ?></h2>

            <?php
            $categoriaAnterior = 0;

            while ($fila = $resultado->fetch_assoc()) {

                if ($fila['idCategoria'] == 1) {
                    $categoria = tDato("cat_1_nombre", "Autos económicos");
                    $enlace = "economico";
                } elseif ($fila['idCategoria'] == 2) {
                    $categoria = tDato("cat_2_nombre", "Camionetas");
                    $enlace = "camioneta";
                } elseif ($fila['idCategoria'] == 3) {
                    $categoria = tDato("cat_3_nombre", "Autos de lujo/Deportivos");
                    $enlace = "lujo";
                } else {
                    $categoria = tDato("cat_4_nombre", "Transporte de carga pesada");
                    $enlace = "carga";
                }

                if ($categoriaAnterior != $fila['idCategoria']) {
            ?>

                    <h2 id="<?php echo $enlace; ?>" class="titulo mt-4">
                        <?php echo $categoria; ?>
                    </h2>

            <?php
                    $categoriaAnterior = $fila['idCategoria'];
                }
            ?>

                <div class="border rounded-4 p-3 mb-3">

                    <div class="row">

                        <!-- Imagen del vehículo -->
                        <div class="col-md-5">

                            <?php if ($fila['imagen'] != NULL) { ?>

                                <img src="<?php echo $fila['imagen']; ?>"
                                     alt="<?php echo $fila['marca']; ?> <?php echo $fila['modelo']; ?>"
                                     class="img-fluid rounded-4 mb-3">

                            <?php } ?>

                        </div>

                        <!-- Información del vehículo -->
                        <div class="col-md-7">

                            <h3 class="titulo">
                                <?php echo $fila['marca']; ?>
                                <?php echo $fila['modelo']; ?>
                                <?php echo $fila['anio']; ?>
                            </h3>

                            <p><?php echo t("categoria_dp"); ?> <?php echo $categoria; ?></p>

                            <p><?php echo t("ia_marca"); ?> <?php echo $fila['marca']; ?></p>

                            <p><?php echo t("ia_modelo"); ?> <?php echo $fila['modelo']; ?></p>

                            <p><?php echo t("ia_anio"); ?> <?php echo $fila['anio']; ?></p>

                            <p><?php echo t("ia_color"); ?> <?php echo $fila['color']; ?></p>

                            <p>
                                <?php echo t("ia_capacidad"); ?>
                                <?php
                                if ($fila['capacidadPasajeros'] == NULL) {
                                    echo t("ia_pendiente");
                                } else {
                                    echo $fila['capacidadPasajeros'] . " " . t("ia_pasajeros");
                                }
                                ?>
                            </p>

                            <p>
                                <?php echo t("ia_transmision"); ?>
                                <?php echo tDato('trans_' . $fila['transmision'], $fila['transmision']); ?>
                            </p>

                            <p>
                                <?php echo t("ia_km"); ?>
                                <?php echo $fila['kilometraje']; ?> km
                            </p>

                            <p>
                                <?php echo t("estado_dp"); ?>
                                <?php echo tDato('est_' . $fila['estado'], $fila['estado']); ?>
                            </p>

                            <?php if ($fila['estado'] == "Disponible") { ?>

                                <?php if ($nombreCliente != "") { ?>

                                    <a href="#formulario"
                                       class="btn btn-dark rounded-4"
                                       onclick="seleccionarVehiculo(<?php echo $fila['idVehiculo']; ?>)">
                                        <?php echo t("ia_solicitar"); ?>
                                    </a>

                                <?php } else { ?>

                                    <a href="inicioSesion.php"
                                       class="btn btn-dark rounded-4">
                                        <?php echo t("ia_login_alquilar"); ?>
                                    </a>

                                <?php } ?>

                            <?php } else { ?>

                                <p><?php echo t("ia_nodisp"); ?></p>

                            <?php } ?>

                        </div>

                    </div>

                </div>

            <?php } ?>

        </section>

        <!-- Formulario de renta -->
        <section id="formulario" class="container mt-5 inicioSe2 p-4">

            <h2 class="titulo"><?php echo t("ia_form"); ?></h2>

            <?php if ($nombreCliente != "") { ?>

                <p>
                    <?php echo t("ia_form_intro"); ?>
                </p>

                <form action="resumenReserva.php"
                      method="POST"
                      onsubmit="return validarReserva()">

                    <div class="mb-3">

                        <label for="nombre" class="form-label">
                            <?php echo t("l_nombre_completo"); ?>
                        </label>

                        <input type="text"
                               class="form-control"
                               id="nombre"
                               name="nombre"
                               value="<?php echo htmlspecialchars($nombreCliente); ?>"
                               readonly>

                    </div>

                    <div class="mb-3">

                        <label for="correo" class="form-label">
                            <?php echo t("l_correo_elec"); ?>
                        </label>

                        <input type="email"
                               class="form-control"
                               id="correo"
                               name="correo"
                               value="<?php echo htmlspecialchars($correoCliente); ?>"
                               readonly>

                    </div>

                    <div class="mb-3">

                        <label for="vehiculo" class="form-label">
                            <?php echo t("ia_sel_veh_l"); ?>
                        </label>

                        <select class="form-select"
                                id="vehiculo"
                                name="vehiculo"
                                required>

                            <option value="">
                                <?php echo t("ia_sel_veh"); ?>
                            </option>

                            <?php while ($fila = $resultadoDisponibles->fetch_assoc()) { ?>

                                <option value="<?php echo $fila['idVehiculo']; ?>"
                                        data-sucursal="<?php echo $sucursalPrincipal[$fila['idSucursal']] ?? $fila['idSucursal']; ?>">

                                    <?php echo $fila['marca']; ?>
                                    <?php echo $fila['modelo']; ?>
                                    <?php echo $fila['anio']; ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <!-- Sucursal de recogida -->
                    <div class="mb-3">

                        <label for="sucursalSalida" class="form-label">
                            <?php echo t("ia_suc_rec"); ?>
                        </label>

                        <select class="form-select"
                                id="sucursalSalida"
                                name="sucursalSalida"
                                required>

                            <option value="">
                                <?php echo t("sel_sucursal"); ?>
                            </option>

                            <?php while ($fila = $resultadoSalida->fetch_assoc()) { ?>

                                <option value="<?php echo $fila['idSucursal']; ?>">

                                    <?php echo $fila['nombreSucursal']; ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label for="fechaInicio" class="form-label">
                            <?php echo t("ia_fecha_rec"); ?>
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fechaInicio"
                               name="fechaInicio"
                               required>

                    </div>

                    <div class="mb-3">

                        <label for="horaInicio" class="form-label">
                            <?php echo t("ia_hora_rec"); ?>
                        </label>

                        <input type="time"
                               class="form-control"
                               id="horaInicio"
                               name="horaInicio"
                               required>

                    </div>

                    <!-- Sucursal de devolución -->
                    <div class="mb-3">

                        <label for="sucursalEntrega" class="form-label">
                            <?php echo t("ia_suc_dev"); ?>
                        </label>

                        <select class="form-select"
                                id="sucursalEntrega"
                                name="sucursalEntrega"
                                required>

                            <option value="">
                                <?php echo t("sel_sucursal"); ?>
                            </option>

                            <?php while ($fila = $resultadoEntrega->fetch_assoc()) { ?>

                                <option value="<?php echo $fila['idSucursal']; ?>">

                                    <?php echo $fila['nombreSucursal']; ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label for="fechaFin" class="form-label">
                            <?php echo t("ia_fecha_dev"); ?>
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fechaFin"
                               name="fechaFin"
                               required>

                    </div>

                    <div class="mb-3">

                        <label for="horaFin" class="form-label">
                            <?php echo t("ia_hora_dev"); ?>
                        </label>

                        <input type="time"
                               class="form-control"
                               id="horaFin"
                               name="horaFin"
                               required>

                    </div>

                    <button type="submit"
                            class="btn btn-dark rounded-4">
                        <?php echo t("ia_revisar"); ?>
                    </button>

                </form>

            <?php } else { ?>

                <p><?php echo t("ia_debe_login"); ?></p>

                <a href="inicioSesion.php"
                   class="btn btn-dark rounded-4">
                    <?php echo t("btn_login_min"); ?>
                </a>

            <?php } ?>

        </section>

        <div class="mt-4">
            <a href="categorias.php" class="btn btn-dark rounded-4">
                <?php echo t("volver_categorias"); ?>
            </a>
        </div>

    </main>

    <footer>
        <?php echo footerPag(); ?>
    </footer>

    <script>
        var MENSAJES_RESERVA = <?php echo json_encode(array(
            "campos" => t("js_campos"),
            "pasado" => t("js_pasado"),
            "orden"  => t("js_orden")
        ), JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="js/alquiler.js"></script>

</body>

</html>
