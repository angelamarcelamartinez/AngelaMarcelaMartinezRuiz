<?php
// CRUD de equipos (listar, crear, editar, eliminar) y sus estados.

require_once 'models/Equipo.php';
require_once 'models/Prestamo.php';

class EquipoController
{
    private $modelo;

    public function __construct()
    {
        $this->modelo = new Equipo();
    }

    // ---------- READ: listado con filtros ----------
    public function listar()
    {
        $serial = trim($_GET['serial'] ?? '');
        $tipo   = trim($_GET['tipo'] ?? '');
        $marca  = trim($_GET['marca'] ?? '');
        $estado = $_GET['estado'] ?? '';

        $equipos = $this->modelo->listar($serial, $tipo, $marca, $estado);

        require 'views/menus/header.php';
        require 'views/pcs/listar.php';
        require 'views/menus/footer.php';
    }

    // ---------- CREATE: formulario vacío ----------
    public function formulario()
    {
        $equipo    = null; // null = equipo nuevo
        $tipos     = $this->modelo->tipos();
        $ambientes = $this->modelo->ambientes();

        require 'views/menus/header.php';
        require 'views/pcs/formulario.php';
        require 'views/menus/footer.php';
    }

    // ---------- CREATE: guardar ----------
    public function guardar()
    {
        $serial   = trim($_POST['serial'] ?? '');
        $codigo   = trim($_POST['codigo'] ?? '');
        $tipo     = $_POST['tipo'] ?? '';
        $marca    = trim($_POST['marca'] ?? '');
        $modelo   = trim($_POST['modelo'] ?? '');
        $ambiente = $_POST['ambiente'] ?? '';

        $error = $this->validar($serial, $codigo, $tipo, $marca, $modelo, $ambiente);

        if ($error === null && $this->modelo->existeSerial($serial)) {
            $error = 'Ya existe un equipo con ese serial.';
        }
        if ($error === null && $this->modelo->existeCodigo($codigo)) {
            $error = 'Ya existe un equipo con ese código.';
        }

        if ($error !== null) {
            mensaje('error', $error);
            redirigir('equipo', 'formulario');
        }

        $this->modelo->crear($serial, $codigo, $tipo, $marca, $modelo, $ambiente);
        mensaje('ok', 'Equipo creado.');
        redirigir('equipo', 'listar');
    }

    // ---------- UPDATE: formulario con los datos del equipo ----------
    public function editar()
    {
        $equipo = $this->modelo->obtener($_GET['serial'] ?? '');

        if (!$equipo) {
            mensaje('error', 'El equipo no existe.');
            redirigir('equipo', 'listar');
        }

        $tipos     = $this->modelo->tipos();
        $ambientes = $this->modelo->ambientes();

        require 'views/menus/header.php';
        require 'views/pcs/formulario.php';
        require 'views/menus/footer.php';
    }

    // ---------- UPDATE: guardar los cambios ----------
    public function actualizar()
    {
        $serial   = $_POST['serial'] ?? '';
        $codigo   = trim($_POST['codigo'] ?? '');
        $tipo     = $_POST['tipo'] ?? '';
        $marca    = trim($_POST['marca'] ?? '');
        $modelo   = trim($_POST['modelo'] ?? '');
        $ambiente = $_POST['ambiente'] ?? '';
        $estadoNuevo = $_POST['estado'] ?? '';

        $equipo = $this->modelo->obtener($serial);
        if (!$equipo) {
            mensaje('error', 'El equipo no existe.');
            redirigir('equipo', 'listar');
        }

        $volver = 'index.php?controller=equipo&action=editar&serial=' . urlencode($serial);

        $error = $this->validar($serial, $codigo, $tipo, $marca, $modelo, $ambiente);
        if ($error === null && $this->modelo->existeCodigo($codigo, $serial)) {
            $error = 'Ya existe otro equipo con ese código.';
        }
        if ($error === null) {
            $error = $this->revisarCambioDeEstado($equipo['estado_pc'], $estadoNuevo, $serial);
        }

        if ($error !== null) {
            mensaje('error', $error);
            header('Location: ' . $volver);
            exit;
        }

        $this->modelo->actualizar($serial, $codigo, $tipo, $marca, $modelo, $ambiente);

        // Aplicar el cambio de estado (ya fue validado arriba)
        if ($estadoNuevo != $equipo['estado_pc']) {
            $prestamo = new Prestamo();

            if ($estadoNuevo == 'Mantenimiento') {
                // Si estaba asignado sin entregar, la asignación se anula
                $prestamo->anularAsignacion($serial);
                $this->modelo->cambiarEstado($serial, 'Mantenimiento');
            } else {
                // Sale de mantenimiento: queda Disponible y se atiende su fila
                $this->modelo->cambiarEstado($serial, 'Disponible');
                $prestamo->atenderFila($serial);
            }
        }

        mensaje('ok', 'Equipo actualizado.');
        redirigir('equipo', 'listar');
    }

    // ---------- DELETE ----------
    public function eliminar()
    {
        $serial = $_POST['serial'] ?? '';
        $equipo = $this->modelo->obtener($serial);

        if (!$equipo) {
            mensaje('error', 'El equipo no existe.');
            redirigir('equipo', 'listar');
        }
        if ($equipo['estado_pc'] == 'Prestado' || $equipo['estado_pc'] == 'Reservado por Turno') {
            mensaje('error', 'No se puede eliminar un equipo que está prestado.');
            redirigir('equipo', 'listar');
        }

        try {
            $this->modelo->eliminar($serial);
            mensaje('ok', 'Equipo eliminado.');
        } catch (PDOException $e) {
            // La base de datos no deja borrar un equipo que ya tiene solicitudes
            mensaje('error', 'No se puede eliminar: el equipo ya tiene solicitudes registradas.');
        }

        redirigir('equipo', 'listar');
    }

    // ------------------------------------------------------------------
    // Funciones privadas de apoyo
    // ------------------------------------------------------------------

    // Revisa los campos del formulario. Devuelve el error, o null si está bien.
    private function validar($serial, $codigo, $tipo, $marca, $modelo, $ambiente)
    {
        if ($serial == '' || $codigo == '' || $marca == '' || $modelo == '') {
            return 'Serial, código, marca y modelo son obligatorios.';
        }
        if (strlen($serial) > 50 || strlen($codigo) > 20) {
            return 'El serial admite máximo 50 caracteres y el código máximo 20.';
        }
        if (strlen($marca) > 40 || strlen($modelo) > 60) {
            return 'La marca admite máximo 40 caracteres y el modelo máximo 60.';
        }
        // El tipo y el ambiente deben ser números que existan en la base de datos
        if (!ctype_digit($tipo) || !ctype_digit($ambiente)
            || !$this->modelo->existeTipo($tipo) || !$this->modelo->existeAmbiente($ambiente)) {
            return 'Selecciona el tipo de equipo y el ambiente.';
        }
        return null;
    }

    // Reglas para cambiar el estado de un equipo a mano.
    // Prestado y Reservado por Turno los maneja el sistema, no se escogen.
    private function revisarCambioDeEstado($actual, $nuevo, $serial)
    {
        if ($nuevo == $actual) {
            return null; // no cambió
        }

        if ($nuevo == 'Mantenimiento') {
            $prestamo = new Prestamo();
            if ($prestamo->tienePrestamoVigente($serial)) {
                return 'El equipo está en préstamo. Primero debe devolverse.';
            }
            return null;
        }

        if ($nuevo == 'Disponible') {
            if ($actual != 'Mantenimiento') {
                return 'Solo un equipo en mantenimiento puede pasar a Disponible.';
            }
            return null;
        }

        return 'Ese estado lo maneja el sistema.';
    }
}
