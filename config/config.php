<?php
date_default_timezone_set('America/Bogota');

define('HORAS_MAXIMAS', 8);           
define('HORAS_PARA_RECLAMAR', 1);      
define('MINIMO_FICHA', 3);           
define('VALOR_HORA_SEMANA', 2000);    
define('VALOR_HORA_FIN_SEMANA', 1000); 


function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}


function chip($estado)
{
    $clase = 'chip-' . strtolower(str_replace(' ', '-', $estado));
    return '<span class="chip ' . $clase . '">' . e($estado) . '</span>';
}


function mensaje($tipo, $texto)
{
    $_SESSION['mensaje'] = ['tipo' => $tipo, 'texto' => $texto];
}


function redirigir($controller, $action)
{
    header('Location: index.php?controller=' . $controller . '&action=' . $action);
    exit;
}

function menuActivo($controller, $acciones)
{
    $controllerActual = $_GET['controller'] ?? '';
    $accionActual     = $_GET['action'] ?? '';

    if ($controller == $controllerActual && in_array($accionActual, $acciones)) {
        return 'activo';
    }
    return '';
}
