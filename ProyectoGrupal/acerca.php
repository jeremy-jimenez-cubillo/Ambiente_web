<?php
require_once "conexion.php";
require_once "funciones_acerca.php";

$mensaje = $_SESSION["acerca_mensaje"] ?? null;
$datos = $_SESSION["acerca_datos"] ?? array();
unset($_SESSION["acerca_mensaje"], $_SESSION["acerca_datos"]);

$preguntas = array();
$redes = array();
$sucursales = array();
$cliente = null;

try {
    $preguntas = preguntasFrecuentes($conexion);
    $redes = redesSociales($conexion);
    $sucursales = listaSucursales($conexion);
    $cliente = datosClienteSesion($conexion);
} catch (mysqli_sql_exception $e) {
    $mensaje = array("tipo" => "danger", "texto" => t("err_bd"));
}

$valorNombre = $datos["nombre"] ?? ($cliente["nombreCliente"] ?? "");
$valorCorreo = $datos["correo"] ?? ($cliente["correo"] ?? "");
$valorTipo = $datos["tipo"] ?? "";
$valorMensaje = $datos["mensaje"] ?? "";
$h = fn($texto) => htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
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
        <title>RentaCR - <?= $h(t("acerca_titulo")) ?></title>
    </head>

    <body class="bodyIPR">
        <header>
            <?php echo headerNav() ?>
        </header>

        <main class="container mt-4 mb-5">

            <h1 class="titulo"><?= $h(t("acerca_titulo")) ?></h1>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?= $h($mensaje["tipo"]) ?>" role="alert">
                    <?= $h($mensaje["texto"]) ?>
                </div>
            <?php endif; ?>

            <section class="text-bg-light border rounded-4 p-4 mb-4">
                <h2 class="h4 titulo"><?= $h(t("acerca_quienes")) ?></h2>
                <p><?= $h(t("acerca_quienes_texto")) ?></p>
                <h3 class="h5 h4Perfil"><?= $h(t("acerca_turistas_t")) ?></h3>
                <p><?= $h(t("acerca_turistas_tx")) ?></p>
                <h3 class="h5 h4Perfil"><?= $h(t("acerca_nacionales_t")) ?></h3>
                <p><?= $h(t("acerca_nacionales_tx")) ?></p>
                <h3 class="h5 h4Perfil"><?= $h(t("acerca_transparencia_t")) ?></h3>
                <p class="mb-0"><?= $h(t("acerca_transparencia_tx")) ?></p>
            </section>

            <section class="mb-4">
                <h2 class="h4 titulo"><?= $h(t("acerca_faq")) ?></h2>
                <div class="accordion" id="faq">
                    <?php foreach ($preguntas as $i => $q): ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button <?= $i ? "collapsed" : "" ?>" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>">
                                    <?= $h($q["p"]) ?>
                                </button>
                            </h3>
                            <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i ? "" : "show" ?>" data-bs-parent="#faq">
                                <div class="accordion-body"><?= $h($q["r"]) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="row g-4 mb-4">
                <section class="col-lg-6">
                    <div class="text-bg-light border rounded-4 p-4 h-100">
                        <h2 class="h4 titulo"><?= $h(t("acerca_contacto")) ?></h2>
                        <p class="mb-1"><?= $h(t("soporte_telefono")) ?>: +506 2222-0000</p>
                        <p class="mb-1">WhatsApp: +506 8888-0000</p>
                        <p class="mb-1"><?= $h(t("soporte_correo")) ?>: info@rentacr.com</p>
                        <p><?= $h(t("acerca_horario")) ?></p>

                        <h2 class="h5 titulo mt-4"><?= $h(t("acerca_redes")) ?></h2>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($redes as $r): ?>
                                <a class="btn btn-dark rounded-4 px-4" href="<?= $h($r["url"]) ?>" target="_blank" rel="noopener">
                                    <?= $h($r["nombre"]) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <section class="col-lg-6">
                    <div class="text-bg-light border rounded-4 p-4 h-100">
                        <h2 class="h4 titulo"><?= $h(t("acerca_ubicacion")) ?></h2>
                        <p><?= $h(t("acerca_ubicacion_intro")) ?></p>
                        <ul class="list-unstyled listaSucursales mb-0">
                            <?php foreach ($sucursales as $s): ?>
                                <li>
                                    <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($s["nombreSucursal"] . " Costa Rica") ?>"
                                       target="_blank" rel="noopener">
                                        <?= $h($s["nombreSucursal"]) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </section>
            </div>

            <section class="text-bg-light border rounded-4 p-4">
                <h2 class="h4 titulo"><?= $h(t("acerca_form")) ?></h2>
                <form method="post" action="procesar_contacto.php">
                    <input type="hidden" name="csrf" value="<?= $h(tokenCsrf()) ?>">
                    <input type="text" name="web" class="d-none" tabindex="-1" autocomplete="off">

                    <div class="mb-3">
                        <label for="nombre" class="form-label"><?= $h(t("campo_nombre")) ?></label>
                        <input type="text" id="nombre" name="nombre" class="form-control" maxlength="100" required
                               placeholder="<?= $h(t("ph_nombre")) ?>" value="<?= $h($valorNombre) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="correo" class="form-label"><?= $h(t("campo_correo")) ?></label>
                        <input type="email" id="correo" name="correo" class="form-control" maxlength="100" required
                               placeholder="<?= $h(t("ph_correo")) ?>" value="<?= $h($valorCorreo) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="tipo" class="form-label"><?= $h(t("campo_tipo")) ?></label>
                        <select id="tipo" name="tipo" class="form-select" required>
                            <option value=""><?= $h(t("tipo_elegir")) ?></option>
                            <?php foreach (TIPOS_CONTACTO as $tipo): ?>
                                <option value="<?= $tipo ?>" <?= $valorTipo === $tipo ? "selected" : "" ?>>
                                    <?= $h(t("tipo_" . strtolower($tipo))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="mensaje" class="form-label"><?= $h(t("campo_mensaje")) ?></label>
                        <textarea id="mensaje" name="mensaje" class="form-control" rows="5" maxlength="500" required
                                  placeholder="<?= $h(t("ph_mensaje")) ?>"><?= $h($valorMensaje) ?></textarea>
                        <div class="text-end contador" id="contador">0/500</div>
                    </div>

                    <button type="submit" class="btn btn-dark rounded-4 px-4"><?= $h(t("btn_enviar")) ?></button>
                </form>
            </section>
        </main>

        <footer>
            <?php echo footerPag() ?>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            const texto = document.getElementById("mensaje");
            const contador = document.getElementById("contador");
            const actualizar = () => contador.textContent = texto.value.length + "/500";
            texto.addEventListener("input", actualizar);
            actualizar();
        </script>
    </body>
</html>
