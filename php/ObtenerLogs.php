echo json_encode(['ok' => true, 'logs' => $registros]);
<?php
header('Content-Type: application/json; charset=UTF-8');
$idUsuario = (int)($_GET['user_id'] ?? 0);
if (!$idUsuario) exit(json_encode(['ok' => false]));

$logFile = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs.txt';
if (!is_file($logFile)) {
  exit(json_encode(['ok' => true, 'logs' => []]));
}

$lineas = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$registros = [];

foreach (array_reverse($lineas) as $linea) {
  $fila = json_decode($linea, true);
  if (!is_array($fila)) continue;
  if ((int)($fila['user_id'] ?? 0) !== $idUsuario) continue;
  $registros[] = $fila;
  if (count($registros) >= 100) break;
}

echo json_encode(['ok' => true, 'logs' => $registros]);
