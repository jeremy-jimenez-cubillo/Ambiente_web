<?php
    $host = "localhost";
    $usuario = "root";
    $password = "";
    $db = "rentacr";

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conexion = new mysqli($host, $usuario, $password, $db);
        $conexion->set_charset("utf8mb4");

    } catch (mysqli_sql_exception $e) {
        exit("No se pudo conectar con la base de datos.");
    }

