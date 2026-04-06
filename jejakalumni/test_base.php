<?php
require_once __DIR__ . '/config/database.php';

echo "BASE_URL defined? -> " . (defined('BASE_URL') ? BASE_URL : 'NOT DEFINED') . "<br>";
echo "function base_url exists? -> " . (function_exists('base_url') ? 'YES' : 'NO') . "<br>";
echo "<pre>Defined constants:\n";
print_r(array_intersect_key(get_defined_constants(true)['user'] ?? [], array_flip(['BASE_URL'])));
echo "</pre>";