<?php
session_start();

// Composer Autoloader (For PDF and Email)
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Simple Autoloader for our MVC classes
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

$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$url = filter_var($url, FILTER_SANITIZE_URL);
$url = explode('/', $url);

$urlMap = [
    'dashboard'     => 'DashboardController',
    'projects'      => 'ProjectController',
    'tasks'         => 'TaskController',
    'categories'    => 'CategoryController',
    'users'         => 'UserController',
    'reports'       => 'ReportController',
    'progress'      => 'ProgressController',
    'auth'          => 'AuthController',
    'page'          => 'PageController',
    'home'          => 'HomeController',
    'logs'          => 'LogController',
    'export'        => 'ExportController',
];

$slug = !empty($url[0]) ? strtolower($url[0]) : 'home';
$controllerName = $urlMap[$slug] ?? (ucwords($slug) . 'Controller');
$methodName = isset($url[1]) && $url[1] !== '' ? $url[1] : 'index';
$params = array_slice($url, 2);

$controllerClass = "App\\Controllers\\" . $controllerName;

if (class_exists($controllerClass)) {
    $controller = new $controllerClass();
    if (method_exists($controller, $methodName)) {
        call_user_func_array([$controller, $methodName], $params);
    } else {
        die("Method <strong>{$methodName}</strong> not found in <strong>{$controllerName}</strong>.");
    }
} else {
    die("Controller <strong>{$controllerName}</strong> not found. (Slug: <strong>{$slug}</strong>)");
}
