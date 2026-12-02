<?php
require_once 'config/database.php';

$controller=$_GET['controller'] ?? 'usuario';
$accion=$_GET['accion'] ?? 'cargar';

$nombre=ucfirst($controller). 'controller';

require_once 'controllers/'. $nombre . '.php';

$controlador=new $nombre();
$controlador->$accion();
