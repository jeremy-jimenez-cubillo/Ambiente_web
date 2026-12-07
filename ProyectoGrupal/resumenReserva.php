
<?php
require_once "funciones.php";
require_once("conexion.php");

// Verificar la sesión del cliente
if (!isset($_SESSION["idCliente"])) {
    header("Location: inicioSesion.php");
    exit();
}

// Verificar los datos del formulario
if (!isset($_POST["vehiculo"]) ||
    !isset($_POST["sucursalSalida"]) ||
    !isset($_POST["sucursalEntrega"]) ||
    !isset($_POST["fechaInicio"]) ||
    !isset($_POST["horaInicio"]) ||
    !isset($_POST["fechaFin"]) ||
    !isset($_POST["horaFin"])) {

    header("Location: informacionAuto.php");
    exit();
}

// Obtener los datos de la reserva
$idCliente = $_SESSION["idCliente"];
$vehiculo = $_POST["vehiculo"];
$sucursalSalida = $_POST["sucursalSalida"];
$sucursalEntrega = $_POST["sucursalEntrega"];

$fechaInicio = $_POST["fechaInicio"];
$horaInicio = $_POST["horaInicio"];

$fechaFin = $_POST["fechaFin"];
$horaFin = $_POST["horaFin"];

// Unir fechas y horas
$inicio = $fechaInicio . " " . $horaInicio . ":00";
$fin = $fechaFin . " " . $horaFin . ":00";

// Validar el formato de las fechas
$recogida = DateTime::createFromFormat("Y-m-d H:i:s", $inicio);
$devolucion = DateTime::createFromFormat("Y-m-d H:i:s", $fin);

// Consultar cliente autenticado
$stmt = $conexion->prepare(
    "SELECT nombreCliente, correo
     FROM Clientes WHERE idCliente = ?"
);

$stmt->bind_param("i", $idCliente);
$stmt->execute();

$resultado = $stmt->get_result();
$cliente = $resultado->fetch_assoc();

if (!$cliente) {
    unset($_SESSION["idCliente"]);
    header("Location: inicioSesion.php");
    exit();
}

// Consultar vehículo seleccionado
$stmt = $conexion->prepare(
    "SELECT * FROM Vehiculos WHERE idVehiculo = ?"
);

$stmt->bind_param("i", $vehiculo);
$stmt->execute();

$resultado = $stmt->get_result();
$auto = $resultado->fetch_assoc();

if (!$auto) {
    exit("El vehículo seleccionado no existe.");
}

// Consultar categoría
$idCategoria = $auto["idCategoria"];

$stmt = $conexion->prepare(
    "SELECT * FROM Categorias WHERE idCategoria = ?"
);

$stmt->bind_param("i", $idCategoria);
$stmt->execute();

$resultado = $stmt->get_result();
$categoria = $resultado->fetch_assoc();

// Consultar sucursal de recogida
$stmt = $conexion->prepare(
    "SELECT * FROM Sucursales WHERE idSucursal = ?"
);

$stmt->bind_param("i", $sucursalSalida);
$stmt->execute();

$resultado = $stmt->get_result();
$salida = $resultado->fetch_assoc();

// Consultar sucursal de devolución
$stmt = $conexion->prepare(
    "SELECT * FROM Sucursales WHERE idSucursal = ?"
);

$stmt->bind_param("i", $sucursalEntrega);
$stmt->execute();

$resultado = $stmt->get_result();
$entrega = $resultado->fetch_assoc();

if (!$salida || !$entrega || !$categoria) {
    exit("Los datos seleccionados no son válidos.");
}

// Variables para las validaciones y cálculos
$mensaje = "";
$tipoMensaje = "danger";
$reservaValida = false;

$diasAlquiler = 0;
$subtotal = 0;
$deposito = $categoria["deposito"];
$total = 0;

// Validaciones de la reserva
if (!$recogida || !$devolucion ||
    $recogida->format("Y-m-d H:i:s") != $inicio ||
    $devolucion->format("Y-m-d H:i:s") != $fin) {

    $mensaje = "Debe ingresar fechas y horas válidas.";

} elseif ($inicio < date("Y-m-d H:i:s")) {

    $mensaje = "La fecha y hora de recogida no pueden ser anteriores a las actuales.";

} elseif ($fin <= $inicio) {

    $mensaje = "La devolución debe ser posterior a la recogida.";

} elseif ($auto["estado"] != "Disponible") {

    $mensaje = "El vehículo no está disponible.";

} elseif ($auto["idSucursal"] != $sucursalSalida) {

    $mensaje = "El vehículo no se encuentra en la sucursal de recogida seleccionada.";

} else {

    // Consultar reservas superpuestas
    $stmt = $conexion->prepare(
        "SELECT idAlquiler
         FROM ReservaAlquileres
         WHERE idVehiculo = ?
         AND (estado = 'Reservada' OR estado = 'En curso')
         AND fechaInicio < ?
         AND fechaFin > ?"
    );

    $stmt->bind_param("iss", $vehiculo, $fin, $inicio);
    $stmt->execute();

    $resultadoReservas = $stmt->get_result();

    if ($resultadoReservas->num_rows > 0) {

        $mensaje = "El vehículo ya tiene una reserva para las fechas seleccionadas.";

    } else {

        // Calcular los días de alquiler
        $stmt = $conexion->prepare(
            "SELECT DATEDIFF(?, ?) AS diasAlquiler"
        );

        $stmt->bind_param("ss", $fechaFin, $fechaInicio);
        $stmt->execute();

        $resultadoDias = $stmt->get_result();
        $filaDias = $resultadoDias->fetch_assoc();

        $diasAlquiler = $filaDias["diasAlquiler"];

        // Cobrar un día adicional si se excede la hora
        if ($horaFin > $horaInicio) {
            $diasAlquiler = $diasAlquiler + 1;
        }

        // El alquiler mínimo es de un día
        if ($diasAlquiler < 1) {
            $diasAlquiler = 1;
        }

        // Calcular los montos
        $subtotal = $diasAlquiler * $categoria["tarifaDia"];
        $total = $subtotal + $deposito;

        $mensaje = "No existen reservas superpuestas para el período seleccionado.";
        $tipoMensaje = "success";
        $reservaValida = true;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>RentaCR - Resumen de Reserva</title>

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

        <section class="container inicioSe2 p-4">

            <h1 class="titulo">Resumen de Reserva</h1>

            <div class="row mt-4">

                <div class="col-md-5">

                    <img src="<?php echo htmlspecialchars($auto['imagen']); ?>"
                         class="img-fluid rounded-4"
                         alt="Vehículo seleccionado">

                </div>

                <div class="col-md-7">

                    <h2 class="titulo">
                        <?php echo htmlspecialchars($auto['marca']); ?>
                        <?php echo htmlspecialchars($auto['modelo']); ?>
                        <?php echo $auto['anio']; ?>
                    </h2>

                    <p>
                        Categoría:
                        <?php echo htmlspecialchars($categoria['nombreCategoria']); ?>
                    </p>

                    <p>
                        Tarifa diaria:
                        ₡<?php echo $categoria['tarifaDia']; ?>
                    </p>

                    <p>
                        Depósito:
                        ₡<?php echo $deposito; ?>
                    </p>

                    <p>
                        Estado:
                        <?php echo htmlspecialchars($auto['estado']); ?>
                    </p>

                </div>

            </div>

            <hr>

            <!-- Datos del cliente -->

            <h3 class="titulo">Datos del Cliente</h3>

            <p>
                Nombre:
                <?php echo htmlspecialchars($cliente['nombreCliente']); ?>
            </p>

            <p>
                Correo electrónico:
                <?php echo htmlspecialchars($cliente['correo']); ?>
            </p>

            <hr>

            <!-- Datos de recogida -->

            <h3 class="titulo">Datos de Recogida</h3>

            <p>
                Sucursal:
                <?php echo htmlspecialchars($salida['nombreSucursal']); ?>
            </p>

            <p>
                Fecha:
                <?php echo htmlspecialchars($fechaInicio); ?>
            </p>

            <p>
                Hora:
                <?php echo htmlspecialchars($horaInicio); ?>
            </p>

            <hr>

            <!-- Datos de devolución -->

            <h3 class="titulo">Datos de Devolución</h3>

            <p>
                Sucursal:
                <?php echo htmlspecialchars($entrega['nombreSucursal']); ?>
            </p>

            <p>
                Fecha:
                <?php echo htmlspecialchars($fechaFin); ?>
            </p>

            <p>
                Hora:
                <?php echo htmlspecialchars($horaFin); ?>
            </p>

            <hr>

            <!-- Resultado de las validaciones -->

            <div class="alert alert-<?php echo $tipoMensaje; ?>">

                <?php echo $mensaje; ?>

            </div>

            <?php if ($reservaValida) { ?>

                <h3 class="titulo">Costo del Alquiler</h3>

                <table class="table">

                    <thead>
                        <tr>
                            <th>Concepto</th>
                            <th>Monto</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Días de alquiler</td>
                            <td><?php echo $diasAlquiler; ?></td>
                        </tr>

                        <tr>
                            <td>Tarifa diaria</td>
                            <td>₡<?php echo $categoria["tarifaDia"]; ?></td>
                        </tr>

                        <tr>
                            <td>Subtotal del alquiler</td>
                            <td>₡<?php echo $subtotal; ?></td>
                        </tr>

                        <tr>
                            <td>Depósito</td>
                            <td>₡<?php echo $deposito; ?></td>
                        </tr>

                        <tr>
                            <th>Total estimado con depósito</th>
                            <th>₡<?php echo $total; ?></th>
                        </tr>

                    </tbody>

                </table>

                <!-- Formulario para confirmar la reserva -->

                <form action="guardarReserva.php" method="POST">

                    <input type="hidden"
                           name="vehiculo"
                           value="<?php echo htmlspecialchars($vehiculo); ?>">

                    <input type="hidden"
                           name="sucursalSalida"
                           value="<?php echo htmlspecialchars($sucursalSalida); ?>">

                    <input type="hidden"
                           name="sucursalEntrega"
                           value="<?php echo htmlspecialchars($sucursalEntrega); ?>">

                    <input type="hidden"
                           name="fechaInicio"
                           value="<?php echo htmlspecialchars($fechaInicio); ?>">

                    <input type="hidden"
                           name="horaInicio"
                           value="<?php echo htmlspecialchars($horaInicio); ?>">

                    <input type="hidden"
                           name="fechaFin"
                           value="<?php echo htmlspecialchars($fechaFin); ?>">

                    <input type="hidden"
                           name="horaFin"
                           value="<?php echo htmlspecialchars($horaFin); ?>">

                    <button type="submit"
                            class="btn btn-dark rounded-4">
                        Confirmar reserva
                    </button>

                    <a href="informacionAuto.php#formulario"
                       class="btn btn-dark rounded-4">
                        Volver al formulario
                    </a>

                </form>

            <?php } else { ?>

                <a href="informacionAuto.php#formulario"
                   class="btn btn-dark rounded-4">
                    Volver al formulario
                </a>

            <?php } ?>

        </section>

    </main>

    <footer>
        <?php echo footerPag(); ?>
    </footer>

</body>

</html>
