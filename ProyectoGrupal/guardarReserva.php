
<?php
require_once "funciones.php";
require_once("conexion.php");

// Verificar la sesión del cliente
if (!isset($_SESSION["idCliente"])) {
    header("Location: inicioSesion.php");
    exit();
}

// Verificar los datos recibidos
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

$inicio = $fechaInicio . " " . $horaInicio . ":00";
$fin = $fechaFin . " " . $horaFin . ":00";

$recogida = DateTime::createFromFormat("Y-m-d H:i:s", $inicio);
$devolucion = DateTime::createFromFormat("Y-m-d H:i:s", $fin);

// Inicializar variables
$mensaje = "";
$tipoMensaje = "danger";
$reservaGuardada = false;
$diasAlquiler = 0;
$idReserva = 0;
$auto = array();

// Validar fechas y horas
if (!$recogida || !$devolucion ||
    $recogida->format("Y-m-d H:i:s") != $inicio ||
    $devolucion->format("Y-m-d H:i:s") != $fin) {

    $mensaje = "Las fechas y horas no son válidas.";

} elseif ($inicio < date("Y-m-d H:i:s")) {

    $mensaje = "La fecha de recogida no puede ser anterior a la actual.";

} elseif ($fin <= $inicio) {

    $mensaje = "La devolución debe ser posterior a la recogida.";

} else {

    try {

        // Iniciar transacción
        $conexion->begin_transaction();

        // Consultar el cliente autenticado
        $stmt = $conexion->prepare(
            "SELECT idCliente FROM Clientes WHERE idCliente = ?"
        );

        $stmt->bind_param("i", $idCliente);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $cliente = $resultado->fetch_assoc();

        // Consultar y bloquear el vehículo
        $stmt = $conexion->prepare(
            "SELECT * FROM Vehiculos
             WHERE idVehiculo = ?
             FOR UPDATE"
        );

        $stmt->bind_param("i", $vehiculo);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $auto = $resultado->fetch_assoc();

        // Consultar sucursal de devolución
        $stmt = $conexion->prepare(
            "SELECT idSucursal FROM Sucursales
             WHERE idSucursal = ?"
        );

        $stmt->bind_param("i", $sucursalEntrega);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $entrega = $resultado->fetch_assoc();

        if (!$cliente) {

            $mensaje = "El cliente no existe.";

        } elseif (!$auto) {

            $mensaje = "El vehículo seleccionado no existe.";

        } elseif (!$entrega) {

            $mensaje = "La sucursal de devolución no existe.";

        } elseif ($auto["estado"] != "Disponible") {

            $mensaje = "El vehículo no está disponible.";

        } elseif ($auto["idSucursal"] != $sucursalSalida) {

            $mensaje = "El vehículo no se encuentra en la sucursal seleccionada.";

        } else {

            // Verificar nuevamente las reservas superpuestas
            $stmt = $conexion->prepare(
                "SELECT idAlquiler
                 FROM ReservaAlquileres
                 WHERE idVehiculo = ?
                 AND (estado = 'Reservada' OR estado = 'En curso')
                 AND fechaInicio < ?
                 AND fechaFin > ?
                 FOR UPDATE"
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

                if ($horaFin > $horaInicio) {
                    $diasAlquiler = $diasAlquiler + 1;
                }

                if ($diasAlquiler < 1) {
                    $diasAlquiler = 1;
                }

                // Registrar la reserva en MySQL
                $stmt = $conexion->prepare(
                    "INSERT INTO ReservaAlquileres
                    (diasReservado, fechaInicio, fechaFin,
                     idCliente, idSucursal_Salida,
                     idSucursal_Entrega, idVehiculo)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "issiiii",
                    $diasAlquiler,
                    $inicio,
                    $fin,
                    $idCliente,
                    $sucursalSalida,
                    $sucursalEntrega,
                    $vehiculo
                );

                $stmt->execute();

                $idReserva = $conexion->insert_id;

                $conexion->commit();

                $mensaje = "La reserva se registró correctamente.";
                $tipoMensaje = "success";
                $reservaGuardada = true;
            }
        }

        if (!$reservaGuardada) {
            $conexion->rollback();
        }

    } catch (Exception $e) {

        $conexion->rollback();

        $mensaje = "No se pudo registrar la reserva.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <title>RentaCR - Confirmación de Reserva</title>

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

            <h1 class="titulo">Confirmación de Reserva</h1>

            <div class="alert alert-<?php echo $tipoMensaje; ?> mt-4">

                <?php echo $mensaje; ?>

            </div>

            <?php if ($reservaGuardada) { ?>

                <h3 class="titulo">Detalles de la Reserva</h3>

                <p>
                    Número de alquiler:
                    <?php echo $idReserva; ?>
                </p>

                <p>
                    Vehículo:
                    <?php echo htmlspecialchars($auto["marca"]); ?>
                    <?php echo htmlspecialchars($auto["modelo"]); ?>
                    <?php echo $auto["anio"]; ?>
                </p>

                <p>
                    Fecha de recogida:
                    <?php echo htmlspecialchars($inicio); ?>
                </p>

                <p>
                    Fecha de devolución:
                    <?php echo htmlspecialchars($fin); ?>
                </p>

                <p>
                    Días de alquiler:
                    <?php echo $diasAlquiler; ?>
                </p>

                <p>Estado: Reservada</p>

                <hr>

                <a href="perfil.php"
                   class="btn btn-dark rounded-4">
                    Ir a mi perfil
                </a>

            <?php } ?>

            <a href="categorias.php"
               class="btn btn-dark rounded-4">
                Volver a Categorías
            </a>

        </section>

    </main>

    <footer>
        <?php echo footerPag(); ?>
    </footer>

</body>

</html>
