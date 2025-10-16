<?php

$root = realpath(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..');
if ($root === false) { $root = __DIR__ . '/../../'; }
$dir  = $root . DIRECTORY_SEPARATOR . 'onlineOrders';
$file = $dir  . DIRECTORY_SEPARATOR . 'onlineOrders.db';

?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>All Orders</title>
<style>
  body{font-family:system-ui,Arial,sans-serif;background:#FFF8E1;color:#222;margin:0;padding:20px}
  h1{font-size:20px}
  table{border-collapse:collapse;width:100%;background:#fff;border-radius:12px;overflow:hidden}
  th,td{padding:10px;border-bottom:1px solid #eee;text-align:left;font-size:14px}
  th{background:#ffe0b2}
  .wrap{max-width:1100px;margin:0 auto}
  .btn{display:inline-block;margin:10px 0;padding:8px 12px;background:#1b4b8f;color:#fff;border-radius:8px;text-decoration:none}
  code{font-size:12px}
  .muted{color:#777}
</style>
</head>
<body>
<div class="wrap">
  <a href="../cli/bakery.html" class="btn">Back</a>
  <h1>All Orders</h1>
<?php
if (!is_file($file)) {
  echo "<p>No orders yet.</p></div></body></html>";
  exit;
}

$fh = fopen($file, 'rb');
if (!$fh) {
  echo "<p style='color:red'>Cannot open orders file.</p></div></body></html>";
  exit;
}

echo '<table><thead><tr><th>ID</th><th>Customer</th><th>Products</th><th>Subtotal</th><th>VAT</th><th>Total</th><th>Date</th></tr></thead><tbody>';

$MAX_LINE = 4 * 1024 * 1024;
while (!feof($fh)) {
  $line = stream_get_line($fh, $MAX_LINE, PHP_EOL);
  if ($line === false) { break; }
  $line = trim($line);
  if ($line === '') { continue; }

  if (strlen($line) >= $MAX_LINE - 1) {
    while (!feof($fh)) {
      $chunk = stream_get_line($fh, $MAX_LINE, PHP_EOL);
      if ($chunk === false) break;
      if (substr($chunk, -1) === "\n" || substr($chunk, -1) === "\r") break;
      if (strlen($chunk) < $MAX_LINE - 1) break;
    }
    continue;
  }

  $o = @unserialize($line);
  if ($o === false || !is_array($o)) {
    $o = json_decode($line, true);
  }
  if (!is_array($o)) { continue; }

  $products = isset($o['products']) && is_array($o['products']) ? $o['products'] : [];
  $prod = array_map(function($p){
    $q = intval($p['quantity'] ?? 0);
    $nm = htmlspecialchars((string)($p['name'] ?? ''));
    return $nm . ' x' . $q;
  }, $products);
  $prodTxt = htmlspecialchars(implode(', ', $prod));

  $client = htmlspecialchars(((string)($o['customer']['fullName'] ?? '')) . ' — ' . ((string)($o['customer']['email'] ?? '')));

  printf(
    '<tr><td><code>%s</code></td><td>%s</td><td>%s</td><td>€%.2f</td><td>%s%%</td><td><strong>€%.2f</strong></td><td>%s</td></tr>',
    htmlspecialchars((string)($o['orderId'] ?? '')),
    $client,
    $prodTxt,
    floatval($o['subtotal'] ?? 0),
    isset($o['vat_rate']) ? (floatval($o['vat_rate']) * 100) : 0,
    floatval($o['total_with_vat'] ?? 0),
    htmlspecialchars((string)($o['timestamp'] ?? ''))
  );
}
fclose($fh);

echo '</tbody></table>';
?>
</div>
</body>
</html>