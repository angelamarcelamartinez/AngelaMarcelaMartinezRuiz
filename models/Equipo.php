<?php
// Consultas a la tabla equipos y a sus catálogos tipos_pc y ambientes.

class Equipo
{
    private $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ---------- Preguntas de sí o no ----------

    public function existeSerial($serial)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM equipos WHERE serial_pc = :serial');
        $consulta->execute([':serial' => $serial]);
        return $consulta->fetchColumn() > 0;
    }

    // $exceptoSerial sirve al editar: el código del propio equipo no cuenta como repetido
    public function existeCodigo($codigo, $exceptoSerial = '')
    {
        $sql = 'SELECT COUNT(*) FROM equipos WHERE codigo_pc = :codigo AND serial_pc <> :serial';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':codigo' => $codigo, ':serial' => $exceptoSerial]);
        return $consulta->fetchColumn() > 0;
    }

    // Revisan que el tipo y el ambiente escogidos existan en sus catálogos
    public function existeTipo($id_tipo)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM tipos_pc WHERE id_tipo_pc = :id');
        $consulta->execute([':id' => $id_tipo]);
        return $consulta->fetchColumn() > 0;
    }

    public function existeAmbiente($id_ambiente)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM ambientes WHERE id_ambiente = :id');
        $consulta->execute([':id' => $id_ambiente]);
        return $consulta->fetchColumn() > 0;
    }

    // ---------- CREATE ----------

    // Un equipo nuevo siempre empieza Disponible
    public function crear($serial, $codigo, $id_tipo, $marca, $modelo, $id_ambiente)
    {
        $sql = "INSERT INTO equipos (serial_pc, codigo_pc, id_tipo_pc, marca_pc, estado_pc, model_pc, id_ambiente)
                VALUES (:serial, :codigo, :tipo, :marca, 'Disponible', :modelo, :ambiente)";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':serial'   => $serial,
            ':codigo'   => $codigo,
            ':tipo'     => $id_tipo,
            ':marca'    => $marca,
            ':modelo'   => $modelo,
            ':ambiente' => $id_ambiente,
        ]);
    }

    // ---------- READ ----------

    // Lista los equipos. Los filtros son opcionales: si vienen vacíos no filtran nada.
    public function listar($serial = '', $tipo = '', $marca = '', $estado = '')
    {
        $sql = 'SELECT e.*, t.nombre_tipo, a.nombre_ambiente
                FROM equipos e
                JOIN tipos_pc t  ON t.id_tipo_pc  = e.id_tipo_pc
                JOIN ambientes a ON a.id_ambiente = e.id_ambiente
                WHERE (e.serial_pc LIKE :serial OR e.codigo_pc LIKE :codigo)
                  AND t.nombre_tipo LIKE :tipo
                  AND e.marca_pc LIKE :marca';

        $parametros = [
            ':serial' => '%' . $serial . '%',
            ':codigo' => '%' . $serial . '%',
            ':tipo'   => '%' . $tipo . '%',
            ':marca'  => '%' . $marca . '%',
        ];

        // El estado solo filtra si el usuario escogió uno
        if ($estado != '') {
            $sql .= ' AND e.estado_pc = :estado';
            $parametros[':estado'] = $estado;
        }

        $sql .= ' ORDER BY e.codigo_pc';

        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    // Un solo equipo (o false si no existe)
    public function obtener($serial)
    {
        $consulta = $this->db->prepare('SELECT * FROM equipos WHERE serial_pc = :serial');
        $consulta->execute([':serial' => $serial]);
        return $consulta->fetch();
    }

    // Equipos que se pueden pedir: todos menos los que están en Mantenimiento
    public function paraPedir()
    {
        $sql = "SELECT e.serial_pc, e.codigo_pc, e.marca_pc, e.model_pc, e.estado_pc, t.nombre_tipo
                FROM equipos e
                JOIN tipos_pc t ON t.id_tipo_pc = e.id_tipo_pc
                WHERE e.estado_pc <> 'Mantenimiento'
                ORDER BY e.codigo_pc";
        return $this->db->query($sql)->fetchAll();
    }

    public function tipos()
    {
        return $this->db->query('SELECT * FROM tipos_pc ORDER BY nombre_tipo')->fetchAll();
    }

    public function ambientes()
    {
        return $this->db->query('SELECT * FROM ambientes ORDER BY nombre_ambiente')->fetchAll();
    }

    // ---------- UPDATE ----------

    // Cambia los datos del equipo. El serial es la llave primaria y NO se cambia.
    public function actualizar($serial, $codigo, $id_tipo, $marca, $modelo, $id_ambiente)
    {
        $sql = 'UPDATE equipos
                SET codigo_pc = :codigo, id_tipo_pc = :tipo, marca_pc = :marca,
                    model_pc = :modelo, id_ambiente = :ambiente
                WHERE serial_pc = :serial';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':codigo'   => $codigo,
            ':tipo'     => $id_tipo,
            ':marca'    => $marca,
            ':modelo'   => $modelo,
            ':ambiente' => $id_ambiente,
            ':serial'   => $serial,
        ]);
    }

    public function cambiarEstado($serial, $estado)
    {
        $consulta = $this->db->prepare('UPDATE equipos SET estado_pc = :estado WHERE serial_pc = :serial');
        $consulta->execute([':estado' => $estado, ':serial' => $serial]);
    }

    // ---------- DELETE ----------

    public function eliminar($serial)
    {
        $consulta = $this->db->prepare('DELETE FROM equipos WHERE serial_pc = :serial');
        $consulta->execute([':serial' => $serial]);
    }
}
