<?php
require_once "conexion.php";
require_once "funciones_acerca.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: acerca.php");
    exit;
}

try {
    if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
        throw new Exception(t("err_csrf"));
    }
    if (!empty($_POST["web"])) {
        header("Location: acerca.php");
        exit;
    }

    $contacto = validarContacto($_POST);
    $idCliente = $_SESSION["idCliente"] ?? null;
    guardarContacto($conexion, $contacto, $idCliente);

    unset($_SESSION["acerca_datos"]);
    mensajeAcerca("success", t("ok_contacto"));
} catch (mysqli_sql_exception $e) {
    $_SESSION["acerca_datos"] = $_POST;
    mensajeAcerca("danger", t("err_bd"));
} catch (Exception $e) {
    $_SESSION["acerca_datos"] = $_POST;
    mensajeAcerca("danger", $e->getMessage());
}

header("Location: acerca.php");
exit;
