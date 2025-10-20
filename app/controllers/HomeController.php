<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use Mustache\Engine;
use Mustache\Loader\FilesystemLoader;

class HomeController {
    private $mustache;

    public function __construct() {
        $this->mustache = new Engine([
            'loader' => new FilesystemLoader(__DIR__ . '/../views', ['extension' => '.mustache'])
        ]);
    }

    public function index() {
        // Si no hay sesión activa, redirige al login
        if (empty($_SESSION['usuario_id'])) {
            header('Location: /preguntas/public/auth/login');
            exit;
        }

        // Datos del usuario en sesion
        $data = [
            'usuario_nombre' => $_SESSION['usuario_nombre'] ?? 'Usuario',
            'usuario_rol' => $_SESSION['usuario_rol'] ?? ''
        ];

        // Renderiza la vista home
        echo $this->mustache->render('home/home', $data);
    }
}
