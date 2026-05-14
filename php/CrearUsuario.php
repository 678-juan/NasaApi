<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/Conexion.php";

$cuerpo = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$usuario = $cuerpo['username'] ?? '';
$contrasena = $cuerpo['password'] ?? '';

$conexion = obtenerConexion();
if (!$conexion) exit(json_encode(["ok" => false]));

$stmt = $conexion->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
$stmt->bind_param("ss", $usuario, $contrasena);
$exito = $stmt->execute();
$stmt->close();
mysqli_close($conexion);

echo json_encode(["ok" => (bool)$exito]);
