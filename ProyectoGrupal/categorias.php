
<?php
require_once "funciones.php";
require_once("conexion.php");

$sql = "SELECT * FROM Categorias";
$resultado = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>RentaCR - <?php echo t("cat_titulo"); ?></title>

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

        <h1 class="titulo"><?php echo t("cat_titulo"); ?></h1>

        <p>
            <?php echo t("cat_intro"); ?>
        </p>

        <section class="container mt-5 inicioSe2 p-4">

            <h2 class="titulo"><?php echo t("cat_tipos"); ?></h2>

            <ul class="list-unstyled">

                <?php while ($fila = $resultado->fetch_assoc()) { ?>

                    <li class="border rounded-4 p-3 mb-3">

                        <h3 class="titulo">
                            <?php echo tDato('cat_' . $fila['idCategoria'] . '_nombre', $fila['nombreCategoria']); ?>
                        </h3>

                        <p>
                            <?php echo tDato('cat_' . $fila['idCategoria'] . '_desc', $fila['descripcion']); ?>
                        </p>

                        <p>
                            <?php echo t("tarifa_diaria"); ?> ₡<?php echo $fila['tarifaDia']; ?>
                        </p>

                        <p>
                            <?php echo t("deposito"); ?> ₡<?php echo $fila['deposito']; ?>
                        </p>

                        <?php
                        if ($fila['idCategoria'] == 1) {
                            $enlace = "economico";
                        } elseif ($fila['idCategoria'] == 2) {
                            $enlace = "camioneta";
                        } elseif ($fila['idCategoria'] == 3) {
                            $enlace = "lujo";
                        } else {
                            $enlace = "carga";
                        }
                        ?>

                        <a href="informacionAuto.php#<?php echo $enlace; ?>" class="btn btn-dark rounded-4">
                            <?php echo t("cat_ver"); ?>
                        </a>

                    </li>

                <?php } ?>

            </ul>

        </section>

    </main>

    <footer>
        <?php echo footerPag(); ?>
    </footer>

</body>
</html>
