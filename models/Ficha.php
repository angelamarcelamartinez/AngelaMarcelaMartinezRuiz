<?php
// Consultas a la tabla formacion ,las fichas y a sus catálogos.

class Ficha
{
    private $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    public function existe($ficha)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM formacion WHERE ficha_forma = :ficha');
        $consulta->execute([':ficha' => $ficha]);
        return $consulta->fetchColumn() > 0;
    }

    // Revisan que el nivel y el ambiente escogidos existan en sus catálogos
    public function existeNivel($id_nivel)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM niveles_formacion WHERE id_nivel_forma = :id');
        $consulta->execute([':id' => $id_nivel]);
        return $consulta->fetchColumn() > 0;
    }

    public function existeAmbiente($id_ambiente)
    {
        $consulta = $this->db->prepare('SELECT COUNT(*) FROM ambientes WHERE id_ambiente = :id');
        $consulta->execute([':id' => $id_ambiente]);
        return $consulta->fetchColumn() > 0;
    }

    // Todas las fichas con el nombre del nivel y del ambiente
    public function listar()
    {
        $sql = 'SELECT f.ficha_forma, f.nom_forma, f.jornada_forma, n.nombre_nivel, a.nombre_ambiente
                FROM formacion f
                JOIN niveles_formacion n ON n.id_nivel_forma = f.id_nivel_forma
                JOIN ambientes a         ON a.id_ambiente    = f.id_ambiente
                ORDER BY f.ficha_forma';
        return $this->db->query($sql)->fetchAll();
    }

    public function crear($ficha, $nombre, $nivel, $jornada, $ambiente)
    {
        $sql = 'INSERT INTO formacion (ficha_forma, nom_forma, id_nivel_forma, jornada_forma, id_ambiente)
                VALUES (:ficha, :nombre, :nivel, :jornada, :ambiente)';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':ficha'    => $ficha,
            ':nombre'   => $nombre,
            ':nivel'    => $nivel,
            ':jornada'  => $jornada,
            ':ambiente' => $ambiente,
        ]);
    }

    // Catálogos para los desplegables del formulario
    public function niveles()
    {
        return $this->db->query('SELECT * FROM niveles_formacion ORDER BY nombre_nivel')->fetchAll();
    }

    public function ambientes()
    {
        return $this->db->query('SELECT * FROM ambientes ORDER BY nombre_ambiente')->fetchAll();
    }
}
