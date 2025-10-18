<?php
require_once '../app/models/Database.php';

$conn = Database::connect();

if ($conn) {
    echo "✅ Conexión exitosa a la base de datos.";
}
