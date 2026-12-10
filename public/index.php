<?php
session_start();

// Simple Autoloader for our classes
spl_autoload_register(function ($class) {
    $file = dirname(__DIR__) . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once dirname(__DIR__) . '/app/Config/config.php';
require_once dirname(__DIR__) . '/app/Core/Database.php';
require_once dirname(__DIR__) . '/app/Core/Controller.php';
require_once dirname(__DIR__) . '/app/Core/Model.php';

// Get the URL from the query string (we'll set this in .htaccess)
$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$url = filter_var($url, FILTER_SANITIZE_URL);
$url = explode('/', $url);

// Default Controller and Method
$controllerName = !empty($url[0]) ? ucwords($url[0]) . 'Controller' : 'AuthController';
$methodName = isset($url[1]) && $url[1] !== '' ? $url[1] : 'index';
$params = array_slice($url, 2);

$controllerClass = "App\\Controllers\\" . $controllerName;

if (class_exists($controllerClass)) {
    $controller = new $controllerClass();
    if (method_exists($controller, $methodName)) {
        call_user_func_array([$controller, $methodName], $params);
    } else {
        die("Method {$methodName} not found in {$controllerName}");
    }
} else {
    die("Controller {$controllerName} not found.");
}
