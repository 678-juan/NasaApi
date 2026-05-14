<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/Conexion.php";
$conexion = obtenerConexion();
if (!$conexion) { echo json_encode(["ok"=>false]); exit; }

// Leer input (JSON o POST)
$textoEnBruto = file_get_contents('php://input');
$cuerpo = json_decode($textoEnBruto, true);
if (!is_array($cuerpo)) $cuerpo = $_POST;

$nombreEvento = $cuerpo['nombre_evento'] ?? '';
$fechaEvento = $cuerpo['fecha'] ?? '';
$usuario = $cuerpo['usuario'] ?? '';
$idUsuario = (isset($cuerpo['user_id']) && $cuerpo['user_id'] !== null) ? (int)$cuerpo['user_id'] : null;

// mínimo: nombre y fecha
if (!$nombreEvento || !$fechaEvento) { echo json_encode(["ok"=>false, "message"=>"Faltan datos"]); exit; }

// escape simple
$nombreEventoSeguro = mysqli_real_escape_string($conexion, $nombreEvento);
$fechaEventoSegura = mysqli_real_escape_string($conexion, $fechaEvento);
$usuarioSeguro = mysqli_real_escape_string($conexion, $usuario);
$idUsuarioSeguro = $idUsuario !== null ? (int)$idUsuario : 'NULL';

$insertar = "INSERT INTO eventos (nombre_evento, fecha, usuario, user_id) VALUES ('{$nombreEventoSeguro}', '{$fechaEventoSegura}', '{$usuarioSeguro}', {$idUsuarioSeguro})";
$exito = @mysqli_query($conexion, $insertar);
if (!$exito) { echo json_encode(["ok"=>false, "message"=>"Error BD"]); mysqli_close($conexion); exit; }

$idEvento = mysqli_insert_id($conexion);
$puntosOtorgados = 0; $nuevoTotal = null;
if ($idUsuario !== null) {
    $hoy = date('Y-m-d');
    $puntosOtorgados = ($fechaEvento === $hoy) ? 2 : 1;
    $puntos = (int)$puntosOtorgados;
    @mysqli_query($conexion, "INSERT INTO puntos (user_id, puntos) VALUES ({$idUsuarioSeguro}, {$puntos}) ON DUPLICATE KEY UPDATE puntos = puntos + {$puntos}");
    $resultado = mysqli_query($conexion, "SELECT puntos FROM puntos WHERE user_id = {$idUsuarioSeguro} LIMIT 1");
    if ($resultado && $fila = mysqli_fetch_assoc($resultado)) $nuevoTotal = (int)$fila['puntos'];
}

echo json_encode(["ok"=>true, "id"=>$idEvento, "awarded"=>$puntosOtorgados, "new_total"=>$nuevoTotal]);
mysqli_close($conexion);
