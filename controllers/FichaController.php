<?php
// CONTROLADOR Ficha: lista las fichas y crea una nueva.

require_once 'models/Ficha.php';

class FichaController
{
    private $modelo;

    public function __construct()
    {
        $this->modelo = new Ficha(); // modelo que habla con la base de datos
    }

    // Muestra la página con el formulario y la tabla de fichas
    public function listar()
    {
        $fichas    = $this->modelo->listar();
        $niveles   = $this->modelo->niveles();
        $ambientes = $this->modelo->ambientes();

        require 'views/menus/header.php';
        require 'views/fichas.php';
        require 'views/menus/footer.php';
    }

    // Guarda la ficha que llega del formulario
    public function guardar()
    {
        // Datos del formulario (si no llegan, quedan vacíos)
        $ficha    = trim($_POST['ficha'] ?? '');
        $nombre   = trim($_POST['nombre'] ?? '');
        $nivel    = $_POST['nivel'] ?? '';
        $jornada  = $_POST['jornada'] ?? '';
        $ambiente = $_POST['ambiente'] ?? '';

        $error = null; // sin error por ahora

        // Validaciones: nos quedamos con el primer error
        if (!ctype_digit($ficha) || strlen($ficha) < 5 || strlen($ficha) > 10) {
            $error = 'La ficha debe tener solo números (entre 5 y 10 dígitos).';
        } elseif ($nombre == '' || strlen($nombre) > 100) {
            $error = 'El nombre del programa es obligatorio (máximo 100 caracteres).';
        } elseif (!ctype_digit($nivel) || !ctype_digit($ambiente)
                  || !$this->modelo->existeNivel($nivel) || !$this->modelo->existeAmbiente($ambiente)) {
            $error = 'Selecciona el nivel de formación y el ambiente.';
        } elseif (!in_array($jornada, ['Mañana', 'Tarde', 'Noche'])) {
            $error = 'Selecciona la jornada.';
        } elseif ($this->modelo->existe($ficha)) {
            $error = 'Esa ficha ya existe.';
        }

        // Si hay error, avisamos y volvemos a la lista sin guardar
        if ($error !== null) {
            mensaje('error', $error);
            redirigir('ficha', 'listar');
        }

        // Todo bien: guardamos y volvemos a la lista
        $this->modelo->crear($ficha, $nombre, $nivel, $jornada, $ambiente);
        mensaje('ok', 'Ficha creada.');
        redirigir('ficha', 'listar');
    }
}