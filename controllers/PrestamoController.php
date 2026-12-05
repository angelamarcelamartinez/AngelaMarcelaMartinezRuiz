<?php
// CONTROLADOR Prestamo: solicitar un equipo, ver préstamos, entregar, devolver y multas.

require_once 'models/Prestamo.php';
require_once 'models/Devolucion.php';
require_once 'models/Equipo.php';
require_once 'models/Usuario.php';

class PrestamoController
{
    private $modelo;

    public function __construct()
    {
        $this->modelo = new Prestamo();
    }

    // ------------------------------------------------------------------
    // SOLICITAR UN EQUIPO (página de inicio del aprendiz)
    // ------------------------------------------------------------------

    public function solicitar()
    {
        $modeloEquipo   = new Equipo();
        $modeloUsuario  = new Usuario();

        $equipos        = $modeloEquipo->paraPedir();
        $usuario        = $modeloUsuario->buscar($_SESSION['documento']);
        $misSolicitudes = $this->modelo->listar($_SESSION['documento'], 5);

        require 'views/menus/header.php';
        require 'views/stock/registrar.php';
        require 'views/menus/footer.php';
    }

    public function guardarSolicitud()
    {
        $serial = $_POST['serial'] ?? '';
        $horas  = (int) ($_POST['horas'] ?? 0);

        // El modelo decide si queda Asignada, En espera o Rechazada
        $resultado = $this->modelo->solicitar($_SESSION['documento'], $serial, $horas);

        if ($resultado['estado'] == 'Asignada') {
            mensaje('ok', $resultado['mensaje']);
        } elseif ($resultado['estado'] == 'En espera') {
            mensaje('aviso', $resultado['mensaje']);
        } else {
            mensaje('error', $resultado['mensaje']);
        }

        redirigir('prestamo', 'solicitar');
    }

    // ------------------------------------------------------------------
    // LISTA DE PRÉSTAMOS Y ACCIONES (cancelar, entregar)
    // ------------------------------------------------------------------

    public function listar()
    {
        $prestamos = $this->modelo->listar();

        require 'views/menus/header.php';
        require 'views/prestamos.php';
        require 'views/menus/footer.php';
    }

    public function cancelar()
    {
        if ($this->modelo->cancelar($_POST['id_solicitud'] ?? 0)) {
            mensaje('ok', 'Solicitud cancelada.');
        } else {
            mensaje('error', 'Solo se pueden cancelar solicitudes que estén En espera.');
        }
        redirigir('prestamo', 'listar');
    }

    public function entregar()
    {
        $error = $this->modelo->entregar($_POST['id_prestamo'] ?? 0);

        if ($error === null) {
            mensaje('ok', 'Entrega registrada. Se guardaron la fecha de reclamo y la fecha límite.');
        } else {
            mensaje('error', $error);
        }

        redirigir('prestamo', 'listar');
    }

    // ------------------------------------------------------------------
    // DEVOLUCIÓN
    // ------------------------------------------------------------------

    public function devolver()
    {
        $prestamo = $this->modelo->obtener($_GET['id_prestamo'] ?? 0);

        if (!$prestamo || $prestamo['estado_prestamo'] != 'Vigente') {
            mensaje('error', 'Ese préstamo no está vigente.');
            redirigir('prestamo', 'listar');
        }

        require 'views/menus/header.php';
        require 'views/stock/devolver.php';
        require 'views/menus/footer.php';
    }

    public function guardarDevolucion()
    {
        $devolucion = new Devolucion();

        $resultado = $devolucion->registrar(
            $_POST['id_prestamo'] ?? 0,
            $_POST['condicion'] ?? '',
            trim($_POST['observaciones'] ?? '')
        );

        mensaje($resultado['ok'] ? 'ok' : 'error', $resultado['mensaje']);
        redirigir('prestamo', 'listar');
    }

    // ------------------------------------------------------------------
    // MULTAS
    // ------------------------------------------------------------------

    public function multas()
    {
        $devolucion = new Devolucion();
        $multas = $devolucion->listarMultas();

        require 'views/menus/header.php';
        require 'views/multas.php';
        require 'views/menus/footer.php';
    }

    public function pagarMulta()
    {
        $devolucion = new Devolucion();

        if ($devolucion->pagarMulta($_POST['id_multa'] ?? 0)) {
            mensaje('ok', 'Multa registrada como pagada.');
        } else {
            mensaje('error', 'Esa multa no existe o ya estaba pagada.');
        }
        redirigir('prestamo', 'multas');
    }
}
