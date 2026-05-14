<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/Conexion.php";

$cuerpo = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$usuario = $cuerpo['username'] ?? '';
$contrasena = $cuerpo['password'] ?? '';

$conexion = obtenerConexion();
if (!$conexion) exit(json_encode(["ok" => false]));

$stmt = $conexion->prepare("SELECT id FROM users WHERE username = ? AND password = ? LIMIT 1");
$stmt->bind_param("ss", $usuario, $contrasena);
$stmt->execute();
$resultado = $stmt->get_result();
$fila = $resultado->fetch_assoc();

$stmt->close();
mysqli_close($conexion);

echo json_encode($fila ? ["ok" => true, "user_id" => (int)$fila['id'], "username" => $usuario] : ["ok" => false]);
