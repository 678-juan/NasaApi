<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/Conexion.php";
$cuerpo = json_decode(file_get_contents('php://input'), true);
if (!is_array($cuerpo)) $cuerpo = $_POST;

$nombreUsuario = $cuerpo['username'] ?? '';
$contrasena = $cuerpo['password'] ?? '';

$conexion = obtenerConexion();
if (!$conexion) { echo json_encode(["ok" => false]); exit; }

$usuarioSeguro = mysqli_real_escape_string($conexion, $nombreUsuario);
$contrasenaSegura = mysqli_real_escape_string($conexion, $contrasena);

$exito = mysqli_query($conexion, "INSERT INTO users (username, password) VALUES ('{$usuarioSeguro}', '{$contrasenaSegura}')");
echo json_encode(["ok" => (bool)$exito]);

mysqli_close($conexion);
