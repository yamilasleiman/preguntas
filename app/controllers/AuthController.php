<?php
//manejo del registro y login
require_once '../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class AuthController{
    private $mustache;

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
        require_once '../app/models/Database.php'; // para usar la conexión

        $nombre     = trim(isset($_POST['nombre_completo']) ? $_POST['nombre_completo'] : '');
        $anio       = (int) (isset($_POST['anio_nacimiento']) ? $_POST['anio_nacimiento'] : 0);
        $sexo       = trim(isset($_POST['sexo']) ? $_POST['sexo'] : '');
        $pais       = trim(isset($_POST['pais']) ? $_POST['pais'] : '');
        $ciudad     = trim(isset($_POST['ciudad']) ? $_POST['ciudad'] : '');
        $email      = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $pass       = isset($_POST['password']) ? $_POST['password'] : '';
        $pass2      = isset($_POST['password_repeat']) ? $_POST['password_repeat'] : '';
        $username   = trim(isset($_POST['username']) ? $_POST['username'] : '');
        $fotoPerfil = isset($_FILES['foto_perfil']) ? $_FILES['foto_perfil'] : null;

        $errors = [];

        // Validaciones básicas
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

        // 📷 Guardar foto (si se subió)
        if ($fotoPerfil && $fotoPerfil['tmp_name']) {
            $dir = '../public/uploads/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $fotoNombre = basename($fotoPerfil['name']);
            $fotoRuta = '../public/uploads/' . $fotoNombre;
            move_uploaded_file($fotoPerfil['tmp_name'], $fotoRuta);
        }

        // 💾 Guardar en base de datos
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

        // Insertar nuevo usuario (rol por defecto: jugador)
        $stmt = $conn->prepare("INSERT INTO usuarios 
        (nombre_completo, anio_nacimiento, sexo, pais, ciudad, email, password, username, foto_perfil, token_verificacion, estado, rol)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'jugador')");
        $stmt->bind_param("sissssssss", $nombre, $anio, $sexo, $pais, $ciudad, $email, $passwordHash, $username, $fotoRuta, $token);
        $stmt->execute();

        // Enviar mail de verificación
        $this->enviarMailVerificacion($email, $token);

        echo $this->mustache->render('auth/register', [
            'errors' => ['Te registraste correctamente. Revisá tu correo para validar tu cuenta.']
        ]);
    }


    private function enviarMailVerificacion($email, $token) {
        $link = "http://localhost/preguntas/public/?controller=Auth&action=verify&token=" . $token;

        $mail = new PHPMailer(true);

        try {
            // Configuración del servidor SMTP
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'SU_MAIL@gmail.com';
            $mail->Password = 'contrasenia_que_te_da_google';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            // Destinatario
            $mail->setFrom('yamila.sleiman01@gmail.com', 'Sistema de Preguntas');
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
        require_once '../app/models/Database.php';
        $conn = Database::connect();
        $token = $_GET['token'] ?? '';

        if ($token === '') {
            echo 'Token invalido';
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

}