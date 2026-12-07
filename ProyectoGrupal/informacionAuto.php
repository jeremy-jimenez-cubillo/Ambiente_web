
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

// Consultar las sucursales
$sqlSucursales = "SELECT * FROM Sucursales";
$resultadoSalida = $conexion->query($sqlSucursales);
$resultadoEntrega = $conexion->query($sqlSucursales);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>RentaCR - Información del Auto</title>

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

        <h1 class="titulo">Información del Vehículo</h1>

        <p>
            Consulte las características de nuestros vehículos
            y seleccione el que mejor se adapte a sus necesidades.
        </p>

        <!-- Catálogo de vehículos -->
        <section class="container mt-5 inicioSe2 p-4">

            <h2 class="titulo">Nuestro Catálogo de Vehículos</h2>

            <?php
            $categoriaAnterior = 0;

            while ($fila = $resultado->fetch_assoc()) {

                if ($fila['idCategoria'] == 1) {
                    $categoria = "Autos económicos";
                    $enlace = "economico";
                } elseif ($fila['idCategoria'] == 2) {
                    $categoria = "Camionetas";
                    $enlace = "camioneta";
                } elseif ($fila['idCategoria'] == 3) {
                    $categoria = "Autos de lujo/Deportivos";
                    $enlace = "lujo";
                } else {
                    $categoria = "Transporte de carga pesada";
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

                            <p>Categoría: <?php echo $categoria; ?></p>

                            <p>Marca: <?php echo $fila['marca']; ?></p>

                            <p>Modelo: <?php echo $fila['modelo']; ?></p>

                            <p>Año: <?php echo $fila['anio']; ?></p>

                            <p>Color: <?php echo $fila['color']; ?></p>

                            <p>
                                Capacidad:
                                <?php
                                if ($fila['capacidadPasajeros'] == NULL) {
                                    echo "Pendiente de registrar";
                                } else {
                                    echo $fila['capacidadPasajeros'] . " pasajeros";
                                }
                                ?>
                            </p>

                            <p>
                                Transmisión:
                                <?php echo $fila['transmision']; ?>
                            </p>

                            <p>
                                Kilometraje:
                                <?php echo $fila['kilometraje']; ?> km
                            </p>

                            <p>
                                Estado:
                                <?php echo $fila['estado']; ?>
                            </p>

                            <?php if ($fila['estado'] == "Disponible") { ?>

                                <?php if ($nombreCliente != "") { ?>

                                    <a href="#formulario"
                                       class="btn btn-dark rounded-4"
                                       onclick="seleccionarVehiculo(<?php echo $fila['idVehiculo']; ?>)">
                                        Solicitar este vehículo
                                    </a>

                                <?php } else { ?>

                                    <a href="inicioSesion.php"
                                       class="btn btn-dark rounded-4">
                                        Iniciar sesión para alquilar
                                    </a>

                                <?php } ?>

                            <?php } else { ?>

                                <p>Vehículo no disponible para alquiler.</p>

                            <?php } ?>

                        </div>

                    </div>

                </div>

            <?php } ?>

        </section>

        <!-- Formulario de renta -->
        <section id="formulario" class="container mt-5 inicioSe2 p-4">

            <h2 class="titulo">Formulario de Renta</h2>

            <?php if ($nombreCliente != "") { ?>

                <p>
                    Complete los siguientes datos para preparar
                    su solicitud de alquiler.
                </p>

                <form action="resumenReserva.php"
                      method="POST"
                      onsubmit="return validarReserva()">

                    <div class="mb-3">

                        <label for="nombre" class="form-label">
                            Nombre completo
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
                            Correo electrónico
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
                            Seleccione el vehículo
                        </label>

                        <select class="form-select"
                                id="vehiculo"
                                name="vehiculo"
                                required>

                            <option value="">
                                Seleccione un vehículo
                            </option>

                            <?php while ($fila = $resultadoDisponibles->fetch_assoc()) { ?>

                                <option value="<?php echo $fila['idVehiculo']; ?>">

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
                            Sucursal de recogida
                        </label>

                        <select class="form-select"
                                id="sucursalSalida"
                                name="sucursalSalida"
                                required>

                            <option value="">
                                Seleccione una sucursal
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
                            Fecha de recogida
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fechaInicio"
                               name="fechaInicio"
                               required>

                    </div>

                    <div class="mb-3">

                        <label for="horaInicio" class="form-label">
                            Hora de recogida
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
                            Sucursal de devolución
                        </label>

                        <select class="form-select"
                                id="sucursalEntrega"
                                name="sucursalEntrega"
                                required>

                            <option value="">
                                Seleccione una sucursal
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
                            Fecha de devolución
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fechaFin"
                               name="fechaFin"
                               required>

                    </div>

                    <div class="mb-3">

                        <label for="horaFin" class="form-label">
                            Hora de devolución
                        </label>

                        <input type="time"
                               class="form-control"
                               id="horaFin"
                               name="horaFin"
                               required>

                    </div>

                    <button type="submit"
                            class="btn btn-dark rounded-4">
                        Revisar reserva
                    </button>

                </form>

            <?php } else { ?>

                <p>Debe iniciar sesión para realizar una reserva.</p>

                <a href="inicioSesion.php"
                   class="btn btn-dark rounded-4">
                    Iniciar sesión
                </a>

            <?php } ?>

        </section>

        <div class="mt-4">
            <a href="categorias.php" class="btn btn-dark rounded-4">
                Volver a Categorías
            </a>
        </div>

    </main>

    <footer>
        <?php echo footerPag(); ?>
    </footer>

    <script src="js/alquiler.js"></script>

</body>

</html>
