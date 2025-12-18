<?php
require("vendor/autoload.php");

spl_autoload_register(function ($class) {
  if (strpos($class, 'Controller') !== false && strpos($class, '\\') === false) {
    $path = 'api/controllers/' . $class . '.php';
    if (file_exists($path)) {
      require_once $path;
      return true;
    }
  }

  return false;
});

require_once __DIR__ . '/api/api/OpenApi.php';

$openapi = \OpenApi\Generator::scan([
  __DIR__ . '/api/controllers',
  __DIR__ . '/api/api/OpenApi.php'
]);

header('Content-Type: application/json');
echo $openapi->toJson();
