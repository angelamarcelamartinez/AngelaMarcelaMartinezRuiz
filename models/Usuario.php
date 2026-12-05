<?php
// Aquí van TODAS las consultas a la tabla "usuario".
// El modelo no muestra nada en pantalla, solo habla con la base de datos.

class Usuario
{
    private $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ---------- Preguntas de sí o no (se usan para validar) ----------

    public function existeDocumento($documento)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM usuario WHERE documento = :documento');
        $consulta->execute([':documento' => $documento]);
        return $consulta->fetchColumn() > 0;
    }

    // $exceptoDocumento sirve al editar: el correo del propio usuario no cuenta como repetido
    public function existeCorreo($correo, $exceptoDocumento = '')
    {
        $sql = 'SELECT COUNT(*) FROM usuario WHERE correo_apre = :correo AND documento <> :documento';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':correo' => $correo, ':documento' => $exceptoDocumento]);
        return $consulta->fetchColumn() > 0;
    }

    public function existeRol($id_rol)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM roles WHERE id_rol = :id_rol');
        $consulta->execute([':id_rol' => $id_rol]);
        return $consulta->fetchColumn() > 0;
    }

    public function existeFicha($ficha)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM formacion WHERE ficha_forma = :ficha');
        $consulta->execute([':ficha' => $ficha]);
        return $consulta->fetchColumn() > 0;
    }

    // ---------- CREATE ----------

    // La contraseña inicial es el documento, pero se guarda CIFRADA (hash).
    // primer_ingreso = 1 obliga a cambiarla la primera vez que entra.
    public function crear($documento, $nombres, $correo, $tel, $id_rol, $estado, $ficha)
    {
        $sql = 'INSERT INTO usuario
                    (documento, nombres_aprendiz, correo_apre, tel_apre,
                     id_rol, estado_apre, ficha, contrasena, primer_ingreso)
                VALUES
                    (:documento, :nombres, :correo, :tel,
                     :id_rol, :estado, :ficha, :contrasena, 1)';

        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':documento'  => $documento,
            ':nombres'    => $nombres,
            ':correo'     => $correo,
            ':tel'        => $tel,
            ':id_rol'     => $id_rol,
            ':estado'     => $estado,
            ':ficha'      => $ficha,
            ':contrasena' => password_hash($documento, PASSWORD_DEFAULT),
        ]);
    }

    // ---------- READ ----------

    // Un usuario con el nombre de su formación (o false si no existe)
    public function buscar($documento)
    {
        $sql = 'SELECT u.*, f.nom_forma
                FROM usuario u
                JOIN formacion f ON f.ficha_forma = u.ficha
                WHERE u.documento = :documento';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':documento' => $documento]);
        return $consulta->fetch();
    }

    // Todos los usuarios
    public function listar()
    {
        $sql = 'SELECT u.*, f.nom_forma
                FROM usuario u
                JOIN formacion f ON f.ficha_forma = u.ficha
                ORDER BY u.nombres_aprendiz';
        return $this->db->query($sql)->fetchAll();
    }

    // ---------- UPDATE ----------

    public function actualizar($documento, $nombres, $correo, $tel, $ficha)
    {
        $sql = 'UPDATE usuario
                SET nombres_aprendiz = :nombres, correo_apre = :correo,
                    tel_apre = :tel, ficha = :ficha
                WHERE documento = :documento';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':nombres'   => $nombres,
            ':correo'    => $correo,
            ':tel'       => $tel,
            ':ficha'     => $ficha,
            ':documento' => $documento,
        ]);
    }

    // "Eliminar" un usuario = ponerlo Inactivo (así no se pierde su historial)
    public function cambiarEstado($documento, $estado)
    {
        $consulta = $this->db->prepare('UPDATE usuario SET estado_apre = :estado WHERE documento = :documento');
        $consulta->execute([':estado' => $estado, ':documento' => $documento]);
    }

    // Guarda la contraseña nueva (cifrada) y marca que ya hizo el primer ingreso
    public function cambiarClave($documento, $clave)
    {
        $sql = 'UPDATE usuario SET contrasena = :contrasena, primer_ingreso = 0 WHERE documento = :documento';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':contrasena' => password_hash($clave, PASSWORD_DEFAULT),
            ':documento'  => $documento,
        ]);
    }

    // Lista de fichas para el formulario de edición
    public function fichas()
    {
        return $this->db->query('SELECT ficha_forma, nom_forma FROM formacion ORDER BY ficha_forma')->fetchAll();
    }
}
