<?php
require_once "otro.php";


function headerNav() {

    $perfil = "";

    if (isset($_SESSION["idCliente"])) {
        $perfil = "<a href='/ProyectoGrupal/Ambiente_web/ProyectoGrupal/perfil.php' class='btn btn-sm btn-outline-secondary'>Perfil</a>";
    }

    return '<link rel="stylesheet" href="css/otro.css">
            <nav class="navbar bg-body-tertiary">
                <div class="container-fluid">
                    <a href="/ProyectoGrupal/Ambiente_web/ProyectoGrupal/inicioSesion.php" class="navbar-brand mb-0 h1 ">RentaCar</a>'
                    . $perfil . menuOtro() . '
                </div>
            </nav> <br>';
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