<?php
require_once "otro.php";


function headerNav() {

    $pagina = basename($_SERVER["SCRIPT_NAME"]);

    $enlaces = array(
        "index.php"      => t("nav_inicio"),
        "categorias.php" => t("nav_alquiler"),
        "acerca.php"     => t("nav_acerca")
    );

    $menu = "";
    foreach ($enlaces as $archivo => $texto) {
        $clase = ($pagina === $archivo) ? "btn-secondary" : "btn-outline-secondary";
        $menu .= "<a href='" . $archivo . "' class='btn btn-sm " . $clase . "'>"
               . htmlspecialchars($texto, ENT_QUOTES, "UTF-8") . "</a>";
    }

    if (isset($_SESSION["idCliente"])) {
        $cuenta = "<a href='perfil.php' class='btn btn-sm btn-outline-secondary'>"
                . htmlspecialchars(t("nav_perfil"), ENT_QUOTES, "UTF-8") . "</a>";
    } else {
        $cuenta = "<a href='inicioSesion.php' class='btn btn-sm btn-outline-secondary'>"
                . htmlspecialchars(t("btn_login_min"), ENT_QUOTES, "UTF-8") . "</a>";
    }

    return '<link rel="stylesheet" href="css/otro.css">
            <nav class="navbar bg-body-tertiary">
                <div class="container-fluid gap-2">
                    <a href="index.php" class="navbar-brand mb-0 h1">RentaCar</a>
                    <div class="d-flex flex-wrap gap-2 me-auto">' . $menu . '</div>
                    <div class="d-flex flex-wrap align-items-center gap-2">' . $cuenta . menuOtro() . '</div>
                </div>
            </nav> <br>';
}

// Dos filas de Sucursales cuentan como la misma sucursal si tienen el mismo nombre.
function mismaSucursal($conexion, $idA, $idB) {

    $statment = $conexion->prepare(
        "SELECT COUNT(*) AS total
         FROM Sucursales a
         INNER JOIN Sucursales b ON a.nombreSucursal = b.nombreSucursal
         WHERE a.idSucursal = ? AND b.idSucursal = ?"
    );
    $statment->bind_param("ii", $idA, $idB);
    $statment->execute();

    return $statment->get_result()->fetch_assoc()["total"] > 0;
}

function footerPag(){
    return '<br> <p class="fw-light text-center footClass">'
            . htmlspecialchars(t("footer_proyecto"), ENT_QUOTES, "UTF-8") .
            '</p>
            <p class="fw-lighter text-center footClass">SC-502</p>';
}

function autosRentados($conexion, $idCliente) {

    $statment = $conexion->prepare(
        "SELECT v.marca, v.modelo, v.anio, c.nombreCategoria,
                r.fechaInicio, r.estado
         FROM ReservaAlquileres r
         INNER JOIN Vehiculos v ON r.idVehiculo = v.idVehiculo
         INNER JOIN Categorias c ON v.idCategoria = c.idCategoria
         WHERE r.idCliente = ?
         ORDER BY r.fechaInicio DESC"
    );
    $statment->bind_param("i", $idCliente);
    $statment->execute();
    $resultado = $statment->get_result();

    if ($resultado->num_rows == 0) {
        echo '<tr><td colspan="4">Aún no tienes reservas</td></tr>';
    }

    while ($fila = $resultado->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($fila["marca"] . " " . $fila["modelo"] . " " . $fila["anio"]) . '</td>';
        echo '<td>' . htmlspecialchars($fila["nombreCategoria"]) . '</td>';
        echo '<td>' . htmlspecialchars($fila["fechaInicio"]) . '</td>';
        echo '<td>' . htmlspecialchars($fila["estado"]) . '</td>';
        echo '</tr>';
    }
}

function anadirTarjeta($conexion, $idCliente, $titular, $numero, $vencimiento) {

    $numero = str_replace(" ", "", $numero);

    if (longitudTexto($titular) < 3 || longitudTexto($titular) > 100) {
        return "Nombre del titular inválido";
    }
    if (!preg_match('/^[0-9]{13,19}$/', $numero)) {
        return "Número de tarjeta inválido";
    }
    if (!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $vencimiento) || $vencimiento < date("Y-m")) {
        return "Fecha de vencimiento inválida";
    }
    $ultimos4 = substr($numero, -4);

    $statment = $conexion->prepare(
        "INSERT INTO TarjetasClientes (titular, ultimos4, vencimiento, idCliente)
         VALUES (?, ?, ?, ?)"
    );
    $statment->bind_param("sssi", $titular, $ultimos4, $vencimiento, $idCliente);
    $statment->execute();

    return "";
}

function tarjetasGuardadas($conexion, $idCliente) {

    $statment = $conexion->prepare(
        "SELECT titular, ultimos4, vencimiento FROM TarjetasClientes WHERE idCliente = ?"
    );
    $statment->bind_param("i", $idCliente);
    $statment->execute();
    $resultado = $statment->get_result();

    if ($resultado->num_rows == 0) {
        echo '<tr><td>No tienes tarjetas guardadas</td></tr>';
    }

    while ($fila = $resultado->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($fila["titular"]) . '</td>';
        echo '<td>**** **** **** ' . htmlspecialchars($fila["ultimos4"]) . '</td>';
        echo '<td>' . htmlspecialchars($fila["vencimiento"]) . '</td>';
        echo '</tr>';
    }
}

?>