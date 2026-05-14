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
$consulta = mysqli_query($conexion, "SELECT id FROM users WHERE username = '{$usuarioSeguro}' AND password = '{$contrasenaSegura}' LIMIT 1");

if ($consulta && $fila = mysqli_fetch_assoc($consulta)) {
    echo json_encode(["ok" => true, "user_id" => (int)$fila['id'], "username" => $nombreUsuario]);
} else {
    echo json_encode(["ok" => false]);
}

mysqli_close($conexion);
