<?php
header('Content-Type: application/json; charset=UTF-8');

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
$idUsuario = (int)($datos['user_id'] ?? 0);
$accion = trim((string)($datos['accion'] ?? ''));
$evento = $datos['evento_nombre'] ?? null;

if (!$idUsuario || $accion === '') {
	exit(json_encode(['ok' => false]));
}

$logDir = __DIR__ . DIRECTORY_SEPARATOR . 'storage';
$logFile = $logDir . DIRECTORY_SEPARATOR . 'logs.txt';

if (!is_dir($logDir)) {
	@mkdir($logDir, 0777, true);
}

$registro = [
	'user_id' => $idUsuario,
	'accion' => $accion,
	'evento_nombre' => $evento,
	'created_at' => date('Y-m-d H:i:s'),
];

$linea = json_encode($registro, JSON_UNESCAPED_UNICODE) . PHP_EOL;
$exito = @file_put_contents($logFile, $linea, FILE_APPEND | LOCK_EX) !== false;

echo json_encode(['ok' => $exito]);

