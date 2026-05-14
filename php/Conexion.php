<?php

function obtenerConexion()
{
    $servidor = "localhost";
    $usuario = "root";
    $password = "123456";
    $base_datos = "nasaapi";

    mysqli_report(MYSQLI_REPORT_OFF);

    try {
        $conexion = @mysqli_connect($servidor, $usuario, $password, $base_datos);
    } catch (Throwable $error) {
        return null;
    }

    if (!$conexion) {
        return null;
    }

    mysqli_set_charset($conexion, "utf8mb4");
    return $conexion;
}