<?php
require_once '../vendor/autoload.php';

$mustache = new Mustache_Engine;
echo $mustache->render('Hola {{nombre}}!', ['nombre' => 'Yamila']);
