<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  http_response_code(405);
  echo json_encode(['success'=>false,'message'=>'Use GET method.']);
  exit;
}

$root = realpath(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..');
if ($root === false) { $root = __DIR__ . '/../../'; }
$dir  = $root . DIRECTORY_SEPARATOR . 'onlineOrders';
$file = $dir . DIRECTORY_SEPARATOR . 'onlineOrders.db';

$id = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
if ($id === '') {
  http_response_code(400);
  echo json_encode(['success'=>false,'message'=>'Missing required parameter ?id=ORDER_ID']);
  exit;
}

if (!is_file($file) || !is_readable($file)) {
  http_response_code(404);
  echo json_encode(['success'=>false,'message'=>'Orders file not found.']);
  exit;
}

$fh = fopen($file, 'rb');
if ($fh === false) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'Cannot open orders file.']);
  exit;
}

$found = null;
while (!feof($fh)) {
  $line = fgets($fh);
  if ($line === false) { break; }
  $line = trim($line);
  if ($line === '') { continue; }

  $order = @unserialize($line);
  if (!is_array($order)) { continue; }

  $orderId = $order['orderId'] ?? '';
  if (((string)$orderId === $id) || (ctype_digit((string)$orderId) && ctype_digit((string)$id) && intval($orderId) === intval($id))) {
    $found = $order;
    break;
  }
}
fclose($fh);

if ($found === null) {
  http_response_code(404);
  echo json_encode(['success'=>false,'message'=>'Order not found.']);
  exit;
}

echo json_encode(['success'=>true,'order'=>$found], JSON_UNESCAPED_UNICODE);
exit;