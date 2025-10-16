<?php
header('Content-Type: application/json; charset=utf-8');

$root = realpath(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..');
if ($root === false) { $root = __DIR__ . '/../../'; }
$dir  = $root . DIRECTORY_SEPARATOR . 'onlineOrders';
$file = $dir . DIRECTORY_SEPARATOR . 'onlineOrders.db';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success'=>false,'message'=>'Use POST method.']);
  exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
  http_response_code(400);
  echo json_encode(['success'=>false,'message'=>'Invalid JSON body.']);
  exit;
}

$orderId  = isset($data['orderId'])  ? trim($data['orderId'])  : '';
$fullName = isset($data['fullName']) ? trim($data['fullName']) : '';
$address  = isset($data['address'])  ? trim($data['address'])  : '';
$email    = isset($data['email'])    ? trim($data['email'])    : '';
$phone    = isset($data['phone'])    ? trim($data['phone'])    : '';

if ($orderId===''||$fullName===''||$address===''||$email===''||$phone===''){
  http_response_code(400);
  echo json_encode(['success'=>false,'message'=>'Missing required fields.']);
  exit;
}

$products_in = isset($data['products']) && is_array($data['products']) ? $data['products'] : [];
$products = [];
foreach ($products_in as $p){
  $name = isset($p['name']) ? trim($p['name']) : '';
  $price = isset($p['price']) ? floatval($p['price']) : 0.0;
  $selected = !empty($p['selected']);
  $quantity = isset($p['quantity']) ? intval($p['quantity']) : 0;
  if ($selected && $quantity >= 1 && $price >= 0 && $name !== ''){
    $products[] = ['name'=>$name,'price'=>$price,'quantity'=>$quantity];
  }
}
if (count($products)===0){
  http_response_code(400);
  echo json_encode(['success'=>false,'message'=>'No valid products.']);
  exit;
}

$subtotal = 0.0;
foreach ($products as $p){ $subtotal += $p['price'] * $p['quantity']; }
$vat_rate = 0.21;
$total_with_vat = round($subtotal*(1.0+$vat_rate),2);

$order = [
  'orderId'=>$orderId,
  'customer'=>['fullName'=>$fullName,'address'=>$address,'email'=>$email,'phone'=>$phone],
  'products'=>$products,
  'subtotal'=>round($subtotal,2),
  'vat_rate'=>$vat_rate,
  'total_with_vat'=>$total_with_vat,
  'timestamp'=>date('c'),
];


if (!is_dir($dir)) { mkdir($dir,0775,true); }


$fp = fopen($file,'ab');
if (!$fp){
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'Cannot open orders file.']);
  exit;
}
flock($fp, LOCK_EX);
fwrite($fp, serialize($order) . PHP_EOL);
flock($fp, LOCK_UN);
fclose($fp);

echo json_encode(['success'=>true,'orderId'=>$orderId,'total_with_vat'=>$total_with_vat]);
exit;