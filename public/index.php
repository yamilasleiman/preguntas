<?php
// Front Controller - Router limpio

session_start();
error_reporting(E_ALL);
ini_set('display_errors', '1');

error_reporting(E_ALL);
ini_set('display_errors', '1');


spl_autoload_register(function ($class) {
    $paths = [
        '../app/controllers/',
        '../app/models/',
    ];
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});


$url = $_GET['url'] ?? '';
$url = trim($url, '/');
$segments = explode('/', $url);


$controllerName = !empty($segments[0]) ? ucfirst($segments[0]) : 'Home';
$action = isset($segments[1]) && $segments[1] !== '' ? $segments[1] : 'index';


$controllerFile = "../app/controllers/{$controllerName}Controller.php";

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    $controllerClass = $controllerName . 'Controller';

    if (class_exists($controllerClass)) {
        $controller = new $controllerClass();

        if (method_exists($controller, $action)) {
            $controller->$action();
        } else {
            echo "la accion '$action' no existe en el controlador '$controllerClass'.";
        }
    } else {
        echo "la clase del controlador '$controllerClass' no fue encontrada.";
    }
} else {
    echo "El controlador '$controllerName' no existe.";
}
