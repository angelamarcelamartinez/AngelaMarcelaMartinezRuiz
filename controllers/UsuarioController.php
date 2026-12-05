<?php
// CONTROLADOR Usuario: login, cambio de contraseña, carga del CSV y gestión de usuarios.
// El controlador recibe lo que hace el usuario, le pide los datos al modelo
// y decide qué vista mostrar.

require_once 'models/Usuario.php';

class UsuarioController
{
    private $modelo;

    public function __construct()
    {
        $this->modelo = new Usuario();
    }

    // ------------------------------------------------------------------
    // LOGIN Y SESIÓN
    // ------------------------------------------------------------------

    // Muestra el formulario de ingreso
    public function login()
    {
        // Si ya inició sesión, lo mandamos al inicio
        if (isset($_SESSION['documento'])) {
            redirigir('prestamo', 'solicitar');
        }

        require 'views/menus/header.php';
        require 'views/login.php';
        require 'views/menus/footer.php';
    }

    // Revisa el documento y la contraseña
    public function validarLogin()
    {
        $documento = trim($_POST['documento'] ?? '');
        $clave     = $_POST['clave'] ?? '';

        $usuario = $this->modelo->buscar($documento);

        // password_verify compara la contraseña escrita con la que está cifrada en la base de datos
        if (!$usuario || !password_verify($clave, $usuario['contrasena'])) {
            mensaje('error', 'Documento o contraseña incorrectos.');
            redirigir('usuario', 'login');
        }

        if ($usuario['estado_apre'] != 'Activo') {
            mensaje('error', 'Tu usuario está inactivo.');
            redirigir('usuario', 'login');
        }

        // Guardamos en la sesión quién es (así el sistema lo recuerda en las demás páginas)
        session_regenerate_id(true);
        $_SESSION['documento']      = $usuario['documento'];
        $_SESSION['nombres']        = $usuario['nombres_aprendiz'];
        $_SESSION['primer_ingreso'] = $usuario['primer_ingreso'];

        if ($usuario['primer_ingreso'] == 1) {
            redirigir('usuario', 'cambiarClave');
        }

        redirigir('prestamo', 'solicitar');
    }

    public function salir()
    {
        session_destroy();
        header('Location: index.php');
        exit;
    }

    // ------------------------------------------------------------------
    // CAMBIO DE LA CONTRASEÑA INICIAL
    // ------------------------------------------------------------------

    public function cambiarClave()
    {
        require 'views/menus/header.php';
        require 'views/cambiar_clave.php';
        require 'views/menus/footer.php';
    }

    public function guardarClave()
    {
        $nueva     = $_POST['nueva'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';
        $documento = $_SESSION['documento'];

        if (strlen($nueva) < 6) {
            mensaje('error', 'La contraseña debe tener mínimo 6 caracteres.');
            redirigir('usuario', 'cambiarClave');
        }
        if ($nueva == $documento) {
            mensaje('error', 'La contraseña nueva no puede ser igual a tu documento.');
            redirigir('usuario', 'cambiarClave');
        }
        if ($nueva != $confirmar) {
            mensaje('error', 'Las contraseñas no coinciden.');
            redirigir('usuario', 'cambiarClave');
        }

        $this->modelo->cambiarClave($documento, $nueva);
        $_SESSION['primer_ingreso'] = 0;

        mensaje('ok', 'Contraseña cambiada. Ya puedes usar el sistema.');
        redirigir('prestamo', 'solicitar');
    }

    // ------------------------------------------------------------------
    // CARGA DE USUARIOS DESDE UN ARCHIVO CSV (el aprendiz lo selecciona y lo sube)
    // ------------------------------------------------------------------

    // Muestra el formulario para escoger el archivo
    public function cargarCsv()
    {
        $resultado = null; // todavía no se ha subido nada

        require 'views/menus/header.php';
        require 'views/cargar_csv.php';
        require 'views/menus/footer.php';
    }

    // Recibe el archivo, lo lee fila por fila y crea los usuarios
    public function subirCsv()
    {
        $resultado = ['creados' => 0, 'errores' => []];

        $subido = $_FILES['archivo'] ?? null;

        if (!$subido || $subido['error'] != UPLOAD_ERR_OK) {
            $resultado['errores'][] = 'Selecciona un archivo CSV.';
        } elseif (strtolower(pathinfo($subido['name'], PATHINFO_EXTENSION)) != 'csv') {
            $resultado['errores'][] = 'El archivo debe ser .csv';
        } else {
            // Excel en Windows suele guardar el CSV en ANSI (tildes y ñ se dañan).
            // Si el archivo no es UTF-8, lo convertimos antes de leerlo.
            $contenido = file_get_contents($subido['tmp_name']);
            if (!mb_check_encoding($contenido, 'UTF-8')) {
                $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
            }
            $archivo = fopen('php://temp', 'r+');
            fwrite($archivo, $contenido);
            rewind($archivo);

            $titulos = fgetcsv($archivo, 0, ';'); // la primera fila son los títulos: la saltamos
            $numeroFila = 1;

            // Si los títulos vienen en una sola columna, el archivo está separado por comas
            if ($titulos !== false && count($titulos) == 1 && strpos($titulos[0], ',') !== false) {
                $resultado['errores'][] = 'El archivo debe estar separado por punto y coma (;), no por comas.';
                fclose($archivo);
                require 'views/menus/header.php';
                require 'views/cargar_csv.php';
                require 'views/menus/footer.php';
                return;
            }

            while (($fila = fgetcsv($archivo, 0, ';')) !== false) {
                $numeroFila++;

                // Saltar líneas vacías
                if (count($fila) == 1 && trim($fila[0]) == '') {
                    continue;
                }

                // Debe tener las 7 columnas de la guía
                if (count($fila) != 7) {
                    $resultado['errores'][] = 'Fila ' . $numeroFila . ': debe tener 7 columnas.';
                    continue;
                }

                $fila  = array_map('trim', $fila);
                $error = $this->validarFila($fila);

                if ($error !== null) {
                    $resultado['errores'][] = 'Fila ' . $numeroFila . ': ' . $error;
                    continue;
                }

                try {
                    $this->modelo->crear($fila[0], $fila[1], $fila[2], $fila[3], $fila[4], $fila[5], $fila[6]);
                    $resultado['creados']++;
                } catch (PDOException $e) {
                    $resultado['errores'][] = 'Fila ' . $numeroFila . ': no se pudo guardar.';
                }
            }

            fclose($archivo);
        }

        require 'views/menus/header.php';
        require 'views/cargar_csv.php';
        require 'views/menus/footer.php';
    }

    // Revisa una fila del CSV. Devuelve el texto del error, o null si está bien.
    // Orden de las columnas: documento, nombres, correo, teléfono, id_rol, estado, ficha
    private function validarFila($f)
    {
        if (!ctype_digit($f[0]) || strlen($f[0]) < 6 || strlen($f[0]) > 15) {
            return 'el documento debe tener solo números (entre 6 y 15 dígitos).';
        }
        if ($f[1] == '') {
            return 'el nombre está vacío.';
        }
        if (!filter_var($f[2], FILTER_VALIDATE_EMAIL)) {
            return 'el correo no es válido.';
        }
        if (!ctype_digit($f[3]) || strlen($f[3]) < 7 || strlen($f[3]) > 15) {
            return 'el teléfono debe tener solo números.';
        }
        if (!ctype_digit($f[4]) || !$this->modelo->existeRol($f[4])) {
            return 'el rol no existe.';
        }
        if ($f[5] != 'Activo' && $f[5] != 'Inactivo') {
            return 'el estado debe ser Activo o Inactivo.';
        }
        if (!$this->modelo->existeFicha($f[6])) {
            return 'la ficha no existe.';
        }
        if ($this->modelo->existeDocumento($f[0])) {
            return 'ese documento ya está registrado.';
        }
        if ($this->modelo->existeCorreo($f[2])) {
            return 'ese correo ya está registrado.';
        }
        return null;
    }

    // ------------------------------------------------------------------
    // GESTIÓN DE USUARIOS (listar, editar, inactivar)
    // ------------------------------------------------------------------

    public function listar()
    {
        $usuarios = $this->modelo->listar();

        require 'views/menus/header.php';
        require 'views/usuarios.php';
        require 'views/menus/footer.php';
    }

    public function editar()
    {
        $usuario = $this->modelo->buscar($_GET['documento'] ?? '');

        if (!$usuario) {
            mensaje('error', 'El usuario no existe.');
            redirigir('usuario', 'listar');
        }

        $fichas = $this->modelo->fichas();

        require 'views/menus/header.php';
        require 'views/usuario_form.php';
        require 'views/menus/footer.php';
    }

    public function actualizar()
    {
        $documento = $_POST['documento'] ?? '';
        $nombres   = trim($_POST['nombres'] ?? '');
        $correo    = trim($_POST['correo'] ?? '');
        $tel       = trim($_POST['tel'] ?? '');
        $ficha     = $_POST['ficha'] ?? '';

        $volver = 'index.php?controller=usuario&action=editar&documento=' . urlencode($documento);

        if (!$this->modelo->existeDocumento($documento)) {
            mensaje('error', 'El usuario no existe.');
            redirigir('usuario', 'listar');
        }
        if ($nombres == '' || strlen($nombres) > 100 || !filter_var($correo, FILTER_VALIDATE_EMAIL)
            || strlen($correo) > 100 || !ctype_digit($tel) || strlen($tel) > 15
            || !$this->modelo->existeFicha($ficha)) {
            mensaje('error', 'Revisa los datos: nombre (máx. 100), correo, teléfono (solo números, máx. 15) y ficha son obligatorios.');
            header('Location: ' . $volver);
            exit;
        }
        if ($this->modelo->existeCorreo($correo, $documento)) {
            mensaje('error', 'Ese correo ya lo tiene otro usuario.');
            header('Location: ' . $volver);
            exit;
        }

        $this->modelo->actualizar($documento, $nombres, $correo, $tel, $ficha);
        mensaje('ok', 'Usuario actualizado.');
        redirigir('usuario', 'listar');
    }

    // Inactiva o activa a un usuario ("eliminar" sin perder su historial)
    public function cambiarEstado()
    {
        $documento = $_POST['documento'] ?? '';
        $estado    = $_POST['estado'] ?? '';

        if ($documento == $_SESSION['documento']) {
            mensaje('error', 'No puedes inactivar tu propio usuario.');
            redirigir('usuario', 'listar');
        }

        if ($estado == 'Activo' || $estado == 'Inactivo') {
            $this->modelo->cambiarEstado($documento, $estado);
            mensaje('ok', 'Estado del usuario actualizado.');
        }

        redirigir('usuario', 'listar');
    }
}
