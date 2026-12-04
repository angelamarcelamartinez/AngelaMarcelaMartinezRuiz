<?php


class Database
{
    public static function conectar()
    {
        $servidor = 'localhost';
        $base     = 'Angela_PruebaFinal';
        $usuario  = 'root';
        $password = '';

        try {
            $conexion = new PDO(
                "mysql:host=$servidor;dbname=$base;charset=utf8mb4",
                $usuario,
                $password
            );
            
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $conexion;
        } catch (PDOException $e) {
            die('Error de conexión: ' . $e->getMessage());
        }
    }
}
