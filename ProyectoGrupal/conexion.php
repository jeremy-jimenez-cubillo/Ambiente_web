
<?php

$host = "localhost";
$user = "root";
$password = "";
$db = "rentacr";

try {

    $conexion = new mysqli($host, $user, $password, $db);

    $mensajeConexion = "✅ Conexión exitosa";
    $tipoMensaje = "success";

} catch (Exception $e) {

    $mensajeConexion = "❌ Error de conexión: " . $e->getMessage();
    $tipoMensaje = "danger";
}
?>
