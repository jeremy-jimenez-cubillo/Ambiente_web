<?php
require_once "funciones.php";

$h = fn($texto) => htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
$conSesion = isset($_SESSION["idCliente"]);

$modulos = array(
    array(
        "titulo" => t("nav_alquiler"),
        "texto"  => t("idx_alq_tx"),
        "enlace" => "categorias.php",
        "boton"  => t("idx_btn_autos")
    ),
    array(
        "titulo" => t("nav_cuenta"),
        "texto"  => t("idx_cuenta_tx"),
        "enlace" => $conSesion ? "perfil.php" : "inicioSesion.php",
        "boton"  => $conSesion ? t("nav_perfil") : t("btn_login_min")
    ),
    array(
        "titulo" => t("nav_acerca"),
        "texto"  => t("idx_acerca_tx"),
        "enlace" => "acerca.php",
        "boton"  => t("idx_ir")
    ),
    array(
        "titulo" => t("idx_otro_t"),
        "texto"  => t("idx_otro_tx"),
        "enlace" => "soporte.php",
        "boton"  => t("nav_soporte")
    )
);
?>
<!DOCTYPE html>
<html lang="<?= idiomaActual() ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="css/styles.css">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        <title>RentaCR</title>
    </head>

    <body class="bodyIPR">
        <header>
            <?php echo headerNav() ?>
        </header>

        <main class="container mt-4 mb-5">

            <section class="text-bg-light border rounded-4 p-5 mb-5 text-center">
                <h1 class="titulo"><?= $h(t("idx_titulo")) ?></h1>
                <p class="lead"><?= $h(t("idx_sub")) ?></p>
                <a href="categorias.php" class="btn btn-dark rounded-4 px-4"><?= $h(t("idx_btn_autos")) ?></a>
            </section>

            <h2 class="h4 titulo mb-3"><?= $h(t("idx_explorar")) ?></h2>
            <div class="row g-4">
                <?php foreach ($modulos as $m): ?>
                    <div class="col-md-6">
                        <div class="text-bg-light border rounded-4 p-4 h-100 d-flex flex-column">
                            <h3 class="h5 titulo"><?= $h($m["titulo"]) ?></h3>
                            <p class="flex-grow-1"><?= $h($m["texto"]) ?></p>
                            <div>
                                <a href="<?= $h($m["enlace"]) ?>" class="btn btn-dark rounded-4 px-4"><?= $h($m["boton"]) ?></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>

        <footer>
            <?php echo footerPag() ?>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>
