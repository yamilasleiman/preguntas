<?php
class Database {
    private static $connection;

    public static function connect() {
        if (!isset(self::$connection)) {
            $config = parse_ini_file(__DIR__ . '/../config/config.ini', true);

            if ($config === false) {
                die("Error: no se pudo leer el archivo de configuración.");
            }

            $dbConfig = $config['database'];

            $servername = $dbConfig['server'];
            $username   = $dbConfig['user'];
            $password   = $dbConfig['pass'];
            $dbname     = $dbConfig['dbname'];

            self::$connection = new mysqli($servername, $username, $password, $dbname);

            if (self::$connection->connect_error) {
                die("Error de conexión: " . self::$connection->connect_error);
            }
        }

        return self::$connection;
    }
}
?>
