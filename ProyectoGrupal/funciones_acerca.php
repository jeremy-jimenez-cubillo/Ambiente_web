<?php
require_once "funciones.php";

define("TIPOS_CONTACTO", array("Sugerencia", "Reclamo", "Consulta"));

function mensajeAcerca($tipo, $texto)
{
    $_SESSION["acerca_mensaje"] = array("tipo" => $tipo, "texto" => $texto);
}

function tokenCsrf()
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(16));
    }
    return $_SESSION["csrf"];
}

function validarContacto($datos)
{
    $nombre  = trim($datos["nombre"] ?? "");
    $correo  = strtolower(trim($datos["correo"] ?? ""));
    $tipo    = $datos["tipo"] ?? "";
    $mensaje = trim($datos["mensaje"] ?? "");

    if (longitudTexto($nombre) < 3 || longitudTexto($nombre) > 100) {
        throw new Exception(t("err_nombre"));
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 100) {
        throw new Exception(t("err_correo"));
    }
    if (!in_array($tipo, TIPOS_CONTACTO, true)) {
        throw new Exception(t("err_tipo"));
    }
    if (longitudTexto($mensaje) < 10 || longitudTexto($mensaje) > 500) {
        throw new Exception(t("err_mensaje"));
    }

    return array("nombre" => $nombre, "correo" => $correo, "tipo" => $tipo, "mensaje" => $mensaje);
}

function guardarContacto($conexion, $contacto, $idCliente)
{
    $consulta = $conexion->prepare(
        "INSERT INTO MensajesContacto (idCliente, nombre, correo, tipo, mensaje)
         VALUES (?, ?, ?, ?, ?)"
    );
    $consulta->bind_param(
        "issss",
        $idCliente,
        $contacto["nombre"],
        $contacto["correo"],
        $contacto["tipo"],
        $contacto["mensaje"]
    );
    $consulta->execute();
}

function preguntasFrecuentes($conexion)
{
    $en = idiomaActual() === "en";
    $resultado = $conexion->query(
        "SELECT preguntaEs, respuestaEs, preguntaEn, respuestaEn
         FROM PreguntasFrecuentes ORDER BY orden"
    );
    $lista = array();
    while ($fila = $resultado->fetch_assoc()) {
        $lista[] = array(
            "p" => $en ? $fila["preguntaEn"] : $fila["preguntaEs"],
            "r" => $en ? $fila["respuestaEn"] : $fila["respuestaEs"]
        );
    }
    return $lista;
}

function redesSociales($conexion)
{
    return $conexion->query("SELECT nombre, url FROM RedesSociales ORDER BY idRed")->fetch_all(MYSQLI_ASSOC);
}

function listaSucursales($conexion)
{
    return $conexion->query("SELECT DISTINCT nombreSucursal FROM Sucursales ORDER BY nombreSucursal")->fetch_all(MYSQLI_ASSOC);
}

function datosClienteSesion($conexion)
{
    if (!isset($_SESSION["idCliente"])) {
        return null;
    }
    $consulta = $conexion->prepare("SELECT nombreCliente, correo FROM Clientes WHERE idCliente = ?");
    $consulta->bind_param("i", $_SESSION["idCliente"]);
    $consulta->execute();
    return $consulta->get_result()->fetch_assoc();
}
