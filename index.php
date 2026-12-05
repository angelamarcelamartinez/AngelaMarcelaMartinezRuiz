<?php
// Puerta de entrada: todas las páginas pasan por aquí

session_start();

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Prestamo.php';
require_once 'models/Usuario.php';

// controller = qué controlador, action = qué método. Si no vienen, usamos estos
$controller = $_GET['controller'] ?? 'usuario';
$action     = $_GET['action'] ?? 'login';

// Solo existen estos cuatro controladores
if (!in_array($controller, ['usuario', 'equipo', 'prestamo', 'ficha'])) {
    die('Controlador no encontrado');
}

// Páginas que se pueden abrir sin iniciar sesión
$publicas = ['login', 'validarLogin'];
$esPublica = ($controller == 'usuario' && in_array($action, $publicas));

if (!$esPublica) {
    // 1. Si no ha iniciado sesión, lo mandamos al login
    if (!isset($_SESSION['documento'])) {
        redirigir('usuario', 'login');
    }

    // 1b. Si lo inactivaron (o lo borraron) mientras estaba conectado, se cierra su sesión
    $quien = (new Usuario())->buscar($_SESSION['documento']);
    if (!$quien || $quien['estado_apre'] != 'Activo') {
        unset($_SESSION['documento'], $_SESSION['nombres'], $_SESSION['primer_ingreso']);
        mensaje('error', 'Tu usuario está inactivo.');
        redirigir('usuario', 'login');
    }

    // 2. Si es su primer ingreso, solo puede cambiar la contraseña
    $permitidas = ['cambiarClave', 'guardarClave', 'salir'];
    if ($_SESSION['primer_ingreso'] == 1 && !in_array($action, $permitidas)) {
        redirigir('usuario', 'cambiarClave');
    }

    // 3. Antes de mostrar cualquier página, vencemos las asignaciones que
    //    no se reclamaron a tiempo (así la fila siempre está al día)
    $prestamo = new Prestamo();
    $prestamo->vencerAsignaciones();
}

// Armamos el nombre del controlador: usuario -> UsuarioController
$nombre = ucfirst($controller) . 'Controller';

require_once 'controllers/' . $nombre . '.php';

$objeto = new $nombre();

if (!is_callable([$objeto, $action])) {
    die('Acción no encontrada');
}

$objeto->$action();
