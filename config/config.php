<?php
// Aqui se van a definir las reglas del sistema y funciones

date_default_timezone_set('America/Bogota');

define('HORAS_MAXIMAS', 8);             // máximo de horas de un préstamo
define('HORAS_PARA_RECLAMAR', 1);       // horas que tiene el aprendiz para reclamar el equipo asignado
define('MINIMO_FICHA', 3);              // aprendices de una misma ficha en la fila para "Reservado por Turno"
define('VALOR_HORA_SEMANA', 2000);      // multa por cada hora de retraso, de lunes a viernes
define('VALOR_HORA_FIN_SEMANA', 1000);  // multa por cada hora de retraso, sábado y domingo

function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Dibuja la etiqueta de color de un estado
function chip($estado)
{
    $clase = 'chip-' . strtolower(str_replace(' ', '-', $estado));
    return '<span class="chip ' . $clase . '">' . e($estado) . '</span>';
}

// Guarda un mensaje que se muestra una sola vez en la siguiente página
function mensaje($tipo, $texto)
{
    $_SESSION['mensaje'] = ['tipo' => $tipo, 'texto' => $texto];
}

// Manda al usuario a otra página del sistema
function redirigir($controller, $action)
{
    header('Location: index.php?controller=' . $controller . '&action=' . $action);
    exit;
}

// Devuelve 'activo' si el enlace del menú corresponde a la página actual
function menuActivo($controller, $acciones)
{
    $controllerActual = $_GET['controller'] ?? '';
    $accionActual     = $_GET['action'] ?? '';

    if ($controller == $controllerActual && in_array($accionActual, $acciones)) {
        return 'activo';
    }
    return '';
}
