<?php
//manejo del registro y login
require_once '../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class AuthController{
    private $mustache;

    //constructor y renderizado con mustache
    public function __construct(){
        $this->mustache = new Mustache\Engine([
            'loader' => new Mustache\Loader\FilesystemLoader(
                __DIR__ . '/../views',
                ['extension' => '.mustache'] // por claridad
            )
        ]);
    }
    //mostrar el formulario de registro
    public function register(){
        echo $this->mustache->render('auth/register');
    }
    //mostrar el formulario de login

    public function processRegister() {
        require_once __DIR__ . '/../models/Database.php';// para usar la conexión

        $nombre     = trim($_POST['nombre_completo'] ?? '');
        $anio       = (int) ($_POST['anio_nacimiento'] ?? 0);
        $sexo       = trim($_POST['sexo'] ?? '');
        $pais       = trim($_POST['pais'] ?? '');
        $ciudad     = trim($_POST['ciudad'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $pass       = $_POST['password'] ?? '';
        $pass2      = $_POST['password_repeat'] ?? '';
        $username   = trim($_POST['username'] ?? '');
        $fotoPerfil = $_FILES['foto_perfil'] ?? null;

        $errors = [];

        // Validaciones basicas
        if ($nombre === '') $errors[] = 'El nombre completo es obligatorio.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';
        if ($pass === '' || $pass2 === '' || $pass !== $pass2) $errors[] = 'Las contraseñas no coinciden.';
        if (strlen($pass) < 6) $errors[] = 'La contraseña debe tener al menos 6 caracteres.';
        if ($username === '') $errors[] = 'El nombre de usuario es obligatorio.';

        if (!empty($errors)) {
            echo $this->mustache->render('auth/register', ['errors' => $errors]);
            return;
        }

        $passwordHash = password_hash($pass, PASSWORD_BCRYPT);
        $token = bin2hex(random_bytes(16)); // token de verificación
        $fotoRuta = null;

        // guardar foto
        if ($fotoPerfil && $fotoPerfil['tmp_name']) {
            $dir = '../public/uploads/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $fotoNombre = basename($fotoPerfil['name']);
            $fotoRuta = '../public/uploads/' . $fotoNombre;
            move_uploaded_file($fotoPerfil['tmp_name'], $fotoRuta);
        }

        //  Guardar en base de datos
        $conn = Database::connect();

        // Verificar si ya existe el email o username
        $check = $conn->prepare("SELECT * FROM usuarios WHERE email = ? OR username = ?");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            echo $this->mustache->render('auth/register', ['errors' => ['El email o usuario ya existe.']]);
            return;
        }

        // Insertar nuevo usuario (rol por defecto jugador)
        $stmt = $conn->prepare("INSERT INTO usuarios 
        (nombre_completo, anio_nacimiento, sexo, pais, ciudad, email, password, username, foto_perfil, token_verificacion, estado, rol)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'jugador')");
        $stmt->bind_param("sissssssss", $nombre, $anio, $sexo, $pais, $ciudad, $email, $passwordHash, $username, $fotoRuta, $token);
        $stmt->execute();

        // Enviar mail de verificacion
        $this->enviarMailVerificacion($email, $token);

        echo $this->mustache->render('auth/register', [
            'errors' => ['Te registraste correctamente. Revisá tu correo para validar tu cuenta.']
        ]);
    }

    private function enviarMailVerificacion($email, $token) {
        $link = "http://localhost/preguntas/public/auth/verify/" . $token;

        $mail = new PHPMailer(true);

        try {
            // Configuracio del servidor SMTP
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'yamila@gmail.com';
            $mail->Password = 'xxx-xxx';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            // Destinatario
            $mail->setFrom('yamila@gmail.com', 'Sistema de Preguntas');
            $mail->addAddress($email);

            // Contenido del correo
            $mail->isHTML(true);
            $mail->Subject = 'Verificá tu cuenta';
            $mail->Body = "
            <h2>Bienvenido/a!</h2>
            <p>Por favor hacé clic en el siguiente enlace para activar tu cuenta:</p>
            <a href='$link'>$link</a>
        ";

            $mail->send();
        } catch (Exception $e) {
            echo "No se pudo enviar el correo: {$mail->ErrorInfo}";
        }
    }

    public function verify() {
        require_once __DIR__ . '/../models/Database.php';
        $conn = Database::connect();

        // Obtener el token desde la URL limpia: /auth/verify/{token}
        $segments = explode('/', trim($_GET['url'] ?? '', '/'));
        $token = $segments[2] ?? '';

        if ($token === '') {
            echo 'Token inválido';
            return;
        }

        $stmt = $conn->prepare("UPDATE usuarios SET estado = 1 WHERE token_verificacion = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo "Cuenta verificada con éxito 🎉";
        } else {
            echo "El enlace no es válido o ya fue utilizado.";
        }
    }

    public function login() {
        echo $this->mustache->render('auth/login');
    }
    public function processLogin() {
        require_once __DIR__ . '/../models/Database.php';
        session_start(); // para manejar la sesión del usuario

        $usuario = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';

        $errors = [];

        if ($usuario === '' || $password === '') {
            $errors[] = 'Todos los campos son obligatorios.';
            echo $this->mustache->render('auth/login', ['errors' => $errors]);
            return;
        }

        $conn = Database::connect();

        // bscar por username o email
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $usuario, $usuario);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $errors[] = 'Usuario o contraseña incorrectos.';
            echo $this->mustache->render('auth/login', ['errors' => $errors]);
            return;
        }

        $user = $result->fetch_assoc();

        // verificar estado de cuenta
        if ((int)$user['estado'] === 0) {
            $errors[] = 'Tu cuenta aún no fue verificada. Revisá tu correo.';
            echo $this->mustache->render('auth/login', ['errors' => $errors]);
            return;
        }

        // verificar pass
        if (!password_verify($password, $user['password'])) {
            $errors[] = 'Usuario o contraseña incorrectos.';
            echo $this->mustache->render('auth/login', ['errors' => $errors]);
            return;
        }

        // Si todo esta bien → guardar sesion
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario_nombre'] = $user['username'];
        $_SESSION['usuario_rol'] = $user['rol'];

        // Redirigir al home (o donde quieras)
        header('Location: /preguntas/public/home');
        exit;
    }

    public function logout() {
        // Asegurarse de que la sesión esté iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Limpiar la sesión
        $_SESSION = [];
        // Borrar la cookie de sesión (opcional pero recomendado)
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();

        // Redirigir al login
        header('Location: /preguntas/public/auth/login');
        exit;
    }

}