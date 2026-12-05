<?php
// Devolución del equipo y cálculo de la multa.

require_once 'models/Prestamo.php';

class Devolucion
{
    private $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // REGISTRAR LA DEVOLUCIÓN
    // $condicion: Bueno, Con daño o Incompleto.
    // Devuelve un arreglo con 'ok' (true/false) y 'mensaje'.
    public function registrar($id_prestamo, $condicion, $observaciones)
    {
        $modeloPrestamo = new Prestamo();
        $prestamo = $modeloPrestamo->obtener($id_prestamo);

        if (!$prestamo || $prestamo['estado_prestamo'] != 'Vigente') {
            return ['ok' => false, 'mensaje' => 'Este préstamo no está vigente.'];
        }

        if (!in_array($condicion, ['Bueno', 'Con daño', 'Incompleto'])) {
            return ['ok' => false, 'mensaje' => 'Condición del equipo no válida.'];
        }

        $mensaje = 'Devolución registrada.';

        try {
            // Transacción: o se guardan TODOS los pasos, o ninguno
            $this->db->beginTransaction();

            // 1. Guardar la devolución (la fecha_devolucion la pone la base de datos)
            $sql = 'INSERT INTO devoluciones (id_prestamo, condicion, observaciones)
                    VALUES (:prestamo, :condicion, :observaciones)';
            $consulta = $this->db->prepare($sql);
            $consulta->execute([
                ':prestamo'      => $id_prestamo,
                ':condicion'     => $condicion,
                ':observaciones' => ($observaciones == '') ? null : $observaciones,
            ]);
            $id_devolucion = $this->db->lastInsertId();

            // 2. El préstamo queda Devuelto
            $this->db->prepare("UPDATE prestamos SET estado = 'Devuelto' WHERE id_prestamo = :id")
                     ->execute([':id' => $id_prestamo]);

            // 3. si se paso de la fecha limite entonces hay multa
            $consulta = $this->db->prepare('SELECT fecha_devolucion FROM devoluciones WHERE id_devolucion = :id');
            $consulta->execute([':id' => $id_devolucion]);
            $fechaDevolucion = $consulta->fetchColumn();

            $multa = $this->calcularMulta($prestamo['fecha_limite'], $fechaDevolucion);

            if ($multa['valor'] > 0) {
                $sql = 'INSERT INTO multas (id_devolucion, horas_semana, horas_fin_semana, valor_total)
                        VALUES (:devolucion, :hs, :hf, :valor)';
                $this->db->prepare($sql)->execute([
                    ':devolucion' => $id_devolucion,
                    ':hs'         => $multa['horas_semana'],
                    ':hf'         => $multa['horas_fin_semana'],
                    ':valor'      => $multa['valor'],
                ]);
                $mensaje .= ' Multa generada: $' . number_format($multa['valor'], 0, ',', '.') . '.';
            }

            // 4. Estado del equipo: en buen estado queda Disponible; si no, a Mantenimiento
            $estadoEquipo = ($condicion == 'Bueno') ? 'Disponible' : 'Mantenimiento';
            $this->db->prepare('UPDATE equipos SET estado_pc = :estado WHERE serial_pc = :serial')
                     ->execute([':estado' => $estadoEquipo, ':serial' => $prestamo['serial_pc']]);

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['ok' => false, 'mensaje' => 'No se pudo registrar la devolución.'];
        }

        // 5. Si el equipo quedó Disponible, se atiende su fila de espera
        if ($condicion == 'Bueno') {
            $modeloPrestamo->atenderFila($prestamo['serial_pc']);
        } else {
            $mensaje .= ' El equipo pasó a Mantenimiento.';
        }

        return ['ok' => true, 'mensaje' => $mensaje];
    }

    // CÁLCULO DE LA MULTA
    // Cada hora o fracción de retraso cuesta VALOR_HORA_SEMANA de lunes a viernes
    // y VALOR_HORA_FIN_SEMANA los sábados y domingos.
    // Para saber si una hora cae en fin de semana miramos el día en que EMPIEZA esa hora.
    public function calcularMulta($fechaLimite, $fechaDevolucion)
    {
        $limite     = new DateTime($fechaLimite);
        $devolucion = new DateTime($fechaDevolucion);

        $resultado = ['horas_semana' => 0, 'horas_fin_semana' => 0, 'valor' => 0];

        if ($devolucion <= $limite) {
            return $resultado; // llegó a tiempo: sin multa
        }

        // Horas de retraso, redondeando hacia arriba y una fracción cuenta como hora completa
        $segundos = $devolucion->getTimestamp() - $limite->getTimestamp();
        $horas = (int) ceil($segundos / 3600);

        for ($i = 0; $i < $horas; $i++) {
            $hora = clone $limite;
            $hora->modify('+' . $i . ' hour');

            // format('N') da 1 para lunes ... 6 sábado, 7 domingo
            if ($hora->format('N') >= 6) {
                $resultado['horas_fin_semana']++;
            } else {
                $resultado['horas_semana']++;
            }
        }

        $resultado['valor'] = $resultado['horas_semana'] * VALOR_HORA_SEMANA
                            + $resultado['horas_fin_semana'] * VALOR_HORA_FIN_SEMANA;

        return $resultado;
    }

    // MULTAS

    public function listarMultas()
    {
        $sql = 'SELECT m.*, d.fecha_devolucion, u.documento, u.nombres_aprendiz, e.codigo_pc
                FROM multas m
                JOIN devoluciones d ON d.id_devolucion = m.id_devolucion
                JOIN prestamos p    ON p.id_prestamo   = d.id_prestamo
                JOIN solicitudes s  ON s.id_solicitud  = p.id_solicitud
                JOIN usuario u      ON u.documento     = s.documento
                JOIN equipos e      ON e.serial_pc     = s.serial_pc
                ORDER BY m.estado, d.fecha_devolucion DESC';
        return $this->db->query($sql)->fetchAll();
    }

    // Devuelve true si la marcó como pagada, o false si no existe o ya estaba pagada
    public function pagarMulta($id_multa)
    {
        $sql = "UPDATE multas SET estado = 'Pagada', fecha_pago = NOW()
                WHERE id_multa = :id AND estado = 'Pendiente'";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':id' => $id_multa]);
        return $consulta->rowCount() > 0;
    }
}
