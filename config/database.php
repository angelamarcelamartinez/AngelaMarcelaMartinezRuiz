<?php
class Database
{
    private const HOST     = 'localhost';
    private const BASE     = 'Angela_PruebaFinal';
    private const USUARIO  = 'root';
    private const PASSWORD = '';

    public static function conectar(): PDO
    {
        $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::BASE . ';charset=utf8mb4';

        return new PDO($dsn, self::USUARIO, self::PASSWORD, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
