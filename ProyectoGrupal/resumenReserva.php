
<?php
require_once "funciones.php";
require_once("conexion.php");

$vehiculo = $_POST['vehiculo'];

$stmt = $conexion->prepare(
    "SELECT * FROM Vehiculos WHERE idVehiculo = ?"
);

$stmt->bind_param("i", $vehiculo);
$stmt->execute();

$resultado = $stmt->get_result();
$auto = $resultado->fetch_assoc();

$idCategoria = $auto['idCategoria'];

$stmt = $conexion->prepare(
    "SELECT * FROM Categorias WHERE idCategoria = ?"
);

$stmt->bind_param("i", $idCategoria);
$stmt->execute();

$resultado = $stmt->get_result();
$categoria = $resultado->fetch_assoc();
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

                    <img src="<?php echo $auto['imagen']; ?>"
                         class="img-fluid rounded-4">

                </div>

                <div class="col-md-7">

                    <h2 class="titulo">
                        <?php echo $auto['marca']; ?>
                        <?php echo $auto['modelo']; ?>
                        <?php echo $auto['anio']; ?>
                    </h2>

                    <p>
                        Categoría:
                        <?php echo $categoria['nombreCategoria']; ?>
                    </p>

                    <p>
                        Tarifa diaria:
                        ₡<?php echo $categoria['tarifaDia']; ?>
                    </p>

                    <p>
                        Depósito:
                        ₡<?php echo $categoria['deposito']; ?>
                    </p>

                    <p>
                        Estado:
                        <?php echo $auto['estado']; ?>
                    </p>

                </div>

            </div>

            <hr>

            <a href="informacionAuto.php#formulario"
               class="btn btn-dark rounded-4">
                Volver al formulario
            </a>

        </section>

    </main>

    <footer>
        <?php echo footerPag(); ?>
    </footer>

</body>

</html>
