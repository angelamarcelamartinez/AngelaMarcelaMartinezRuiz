<?php
// Solicitudes, fila de espera, asignación y entrega de equipos.
// Recorrido de un equipo:
//   Aprendiz solicita  ->  Solicitud (Asignada / En espera / Rechazada)
//   Si se asigna       ->  Préstamo "Por entregar" (el aprendiz tiene 1 hora para reclamar)
//   Registrar entrega  ->  Préstamo "Vigente"
//   Devolución         ->  Préstamo "Devuelto"  (eso lo hace el modelo Devolucion)

require_once 'config/correo.php';

class Prestamo
{
    private $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // Cuenta filas: ejecuta un SELECT COUNT(*) y devuelve el número
    private function contar($sql, $parametros)
    {
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return (int) $consulta->fetchColumn();
    }

    // 1. REQUISITOS PARA PEDIR UN EQUIPO

    // Devuelve el motivo si el aprendiz NO puede pedir el equipo, o null si sí puede.
    public function validarRequisitos($documento, $serial, $horas)
    {
        if ($horas < 1 || $horas > HORAS_MAXIMAS) {
            return 'Las horas deben estar entre 1 y ' . HORAS_MAXIMAS . '.';
        }

        // El aprendiz debe estar Activo
        $consulta = $this->db->prepare('SELECT estado_apre FROM usuario WHERE documento = :documento');
        $consulta->execute([':documento' => $documento]);
        $estado = $consulta->fetchColumn();
        if ($estado != 'Activo') {
            return 'El aprendiz no está Activo.';
        }

        // El equipo debe existir y no estar en Mantenimiento
        $consulta = $this->db->prepare('SELECT estado_pc FROM equipos WHERE serial_pc = :serial');
        $consulta->execute([':serial' => $serial]);
        $estadoEquipo = $consulta->fetchColumn();
        if ($estadoEquipo === false) {
            return 'El equipo no existe.';
        }
        if ($estadoEquipo == 'Mantenimiento') {
            return 'El equipo está en mantenimiento.';
        }

        // Sin multas pendientes
        $sql = "SELECT COUNT(*) FROM multas m
                JOIN devoluciones d ON d.id_devolucion = m.id_devolucion
                JOIN prestamos p    ON p.id_prestamo   = d.id_prestamo
                JOIN solicitudes s  ON s.id_solicitud  = p.id_solicitud
                WHERE s.documento = :documento AND m.estado = 'Pendiente'";
        if ($this->contar($sql, [':documento' => $documento]) > 0) {
            return 'Tiene multas pendientes por pagar.';
        }

        // Sin préstamo activo (por entregar o vigente)
        $sql = "SELECT COUNT(*) FROM prestamos p
                JOIN solicitudes s ON s.id_solicitud = p.id_solicitud
                WHERE s.documento = :documento AND p.estado IN ('Por entregar', 'Vigente')";
        if ($this->contar($sql, [':documento' => $documento]) > 0) {
            return 'Ya tiene un préstamo activo.';
        }

        // Sin otra solicitud esperando en una fila
        $sql = "SELECT COUNT(*) FROM solicitudes WHERE documento = :documento AND estado = 'En espera'";
        if ($this->contar($sql, [':documento' => $documento]) > 0) {
            return 'Ya está en la fila de un equipo.';
        }

        return null; // cumple todo
    }

    // 2. SOLICITAR UN EQUIPO

    // Guarda la solicitud y decide qué pasa con ella.
    // Devuelve un arreglo con 'estado' y 'mensaje' para mostrarle al aprendiz.
    public function solicitar($documento, $serial, $horas)
    {
        // 1. ¿Cumple los requisitos? Si no, la solicitud queda Rechazada con su motivo
        $motivo = $this->validarRequisitos($documento, $serial, $horas);
        if ($motivo !== null) {
            // Si las horas no son válidas o el equipo no existe, la tabla no deja guardar
            // la solicitud (CHECK y llave foránea): solo avisamos, sin guardarla.
            if ($horas < 1 || $horas > HORAS_MAXIMAS || $motivo == 'El equipo no existe.') {
                return ['estado' => 'Rechazada', 'mensaje' => 'Solicitud rechazada: ' . $motivo];
            }

            $id = $this->guardarSolicitud($documento, $serial, $horas, 'Rechazada', $motivo);
            $this->notificar($id);
            return ['estado' => 'Rechazada', 'mensaje' => 'Solicitud rechazada: ' . $motivo];
        }

        // 2. si el equipo esta libre
        $consulta = $this->db->prepare('SELECT estado_pc FROM equipos WHERE serial_pc = :serial');
        $consulta->execute([':serial' => $serial]);
        $estadoEquipo = $consulta->fetchColumn();

        if ($estadoEquipo == 'Disponible') {
            // Libre: se aprueba y se asigna de una vez
            $id = $this->guardarSolicitud($documento, $serial, $horas, 'Asignada', null);
            $this->asignar($id, $serial, false);
            $this->notificar($id);
            return [
                'estado'  => 'Asignada',
                'mensaje' => 'Equipo asignado. Tienes ' . HORAS_PARA_RECLAMAR . ' hora para reclamarlo.',
            ];
        }

        // Ocupado (Prestado o Reservado por Turno): queda En espera, en la fila de ese equipo
        $this->guardarSolicitud($documento, $serial, $horas, 'En espera', null);
        return ['estado' => 'En espera', 'mensaje' => 'El equipo está ocupado. Quedaste en su fila de espera.'];
    }

    // Inserta la solicitud y devuelve su id
    private function guardarSolicitud($documento, $serial, $horas, $estado, $motivo)
    {
        $sql = 'INSERT INTO solicitudes (documento, serial_pc, horas_solicitadas, estado, motivo_rechazo)
                VALUES (:documento, :serial, :horas, :estado, :motivo)';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':documento' => $documento,
            ':serial'    => $serial,
            ':horas'     => $horas,
            ':estado'    => $estado,
            ':motivo'    => $motivo,
        ]);
        return $this->db->lastInsertId();
    }

    // 3. ASIGNAR UN EQUIPO A UNA SOLICITUD

    // Crea el préstamo "Por entregar" y cambia el estado del equipo.
    // $reservado = true cuando el equipo queda "Reservado por Turno".
    private function asignar($id_solicitud, $serial, $reservado)
    {
        // fecha_asignacion y el estado "Por entregar" los pone la base de datos por defecto
        $consulta = $this->db->prepare('INSERT INTO prestamos (id_solicitud) VALUES (:id)');
        $consulta->execute([':id' => $id_solicitud]);

        $consulta = $this->db->prepare("UPDATE solicitudes SET estado = 'Asignada' WHERE id_solicitud = :id");
        $consulta->execute([':id' => $id_solicitud]);

        $estadoEquipo = $reservado ? 'Reservado por Turno' : 'Prestado';
        $consulta = $this->db->prepare('UPDATE equipos SET estado_pc = :estado WHERE serial_pc = :serial');
        $consulta->execute([':estado' => $estadoEquipo, ':serial' => $serial]);
    }

    // 4. LA FILA DE UN EQUIPO

    // Se llama cuando un equipo queda libre (Disponible). Mira su fila y, si hay alguien
    // esperando, le asigna el equipo.
    //
    // Regla "Reservado por Turno": si en la fila hay MINIMO_FICHA (3) o más aprendices
    // de una misma ficha, el equipo es para el primero de esa ficha y queda Reservado por Turno.
    // Si no, es para el primero de la fila y queda Prestado.
    public function atenderFila($serial)
    {
        // La fila: solicitudes En espera de ese equipo, en orden de llegada,
        // solo de aprendices Activos y sin multas pendientes
        $sql = "SELECT s.id_solicitud, u.ficha
                FROM solicitudes s
                JOIN usuario u ON u.documento = s.documento
                WHERE s.serial_pc = :serial
                  AND s.estado = 'En espera'
                  AND u.estado_apre = 'Activo'
                  AND NOT EXISTS (
                        SELECT 1 FROM multas m
                        JOIN devoluciones d ON d.id_devolucion = m.id_devolucion
                        JOIN prestamos p    ON p.id_prestamo   = d.id_prestamo
                        JOIN solicitudes s2 ON s2.id_solicitud = p.id_solicitud
                        WHERE s2.documento = s.documento AND m.estado = 'Pendiente')
                ORDER BY s.fecha_solicitud, s.id_solicitud";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':serial' => $serial]);
        $fila = $consulta->fetchAll();

        if (count($fila) == 0) {
            return; // nadie espera: el equipo queda Disponible
        }

        // Contamos cuántos hay de cada ficha en la fila
        $porFicha = [];
        foreach ($fila as $turno) {
            $ficha = $turno['ficha'];
            if (!isset($porFicha[$ficha])) {
                $porFicha[$ficha] = 0;
            }
            $porFicha[$ficha]++;
        }

        // Por defecto es para el primero de la fila
        $elegido   = $fila[0];
        $reservado = false;

        // Pero si una ficha tiene 3 o más, gana el primero de esa ficha
        foreach ($fila as $turno) {
            if ($porFicha[$turno['ficha']] >= MINIMO_FICHA) {
                $elegido   = $turno;
                $reservado = true;
                break;
            }
        }

        $this->asignar($elegido['id_solicitud'], $serial, $reservado);
        $this->notificar($elegido['id_solicitud']);
    }

    // 5. ASIGNACIONES QUE NO SE RECLAMARON A TIEMPO

    // Si pasó más de 1 hora desde que se asignó y no se entregó, la asignación vence:
    // el equipo se libera y se atiende la fila.
    public function vencerAsignaciones()
    {
        $sql = "SELECT p.id_prestamo, p.id_solicitud, s.serial_pc
                FROM prestamos p
                JOIN solicitudes s ON s.id_solicitud = p.id_solicitud
                WHERE p.estado = 'Por entregar'
                  AND p.fecha_asignacion < DATE_SUB(NOW(), INTERVAL " . (int) HORAS_PARA_RECLAMAR . " HOUR)";
        $vencidas = $this->db->query($sql)->fetchAll();

        foreach ($vencidas as $v) {
            $this->db->prepare("UPDATE prestamos SET estado = 'Anulado' WHERE id_prestamo = :id")
                     ->execute([':id' => $v['id_prestamo']]);
            $this->db->prepare("UPDATE solicitudes SET estado = 'Vencida' WHERE id_solicitud = :id")
                     ->execute([':id' => $v['id_solicitud']]);
            $this->db->prepare("UPDATE equipos SET estado_pc = 'Disponible' WHERE serial_pc = :serial")
                     ->execute([':serial' => $v['serial_pc']]);

            $this->atenderFila($v['serial_pc']);
        }
    }

    // Cuando un equipo pasa a Mantenimiento, la asignación que no se había entregado se anula
    // y el aprendiz queda libre para pedir otro equipo.
    public function anularAsignacion($serial)
    {
        $sql = "SELECT p.id_prestamo, p.id_solicitud
                FROM prestamos p
                JOIN solicitudes s ON s.id_solicitud = p.id_solicitud
                WHERE s.serial_pc = :serial AND p.estado = 'Por entregar'";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':serial' => $serial]);

        foreach ($consulta->fetchAll() as $p) {
            $this->db->prepare("UPDATE prestamos SET estado = 'Anulado' WHERE id_prestamo = :id")
                     ->execute([':id' => $p['id_prestamo']]);
            $this->db->prepare("UPDATE solicitudes SET estado = 'Cancelada' WHERE id_solicitud = :id")
                     ->execute([':id' => $p['id_solicitud']]);
        }
    }

    // revisa si el equipo tiene un préstamo vigente, ya este entregado y sin devolver
    public function tienePrestamoVigente($serial)
    {
        $sql = "SELECT COUNT(*) FROM prestamos p
                JOIN solicitudes s ON s.id_solicitud = p.id_solicitud
                WHERE s.serial_pc = :serial AND p.estado = 'Vigente'";
        return $this->contar($sql, [':serial' => $serial]) > 0;
    }

    // 6. ENTREGAR EL EQUIPO

    // Registra la entrega: pone la fecha de reclamo (ahora) y la fecha límite (ahora + horas).
    // Devuelve un texto de error, o null si todo salió bien.
    public function entregar($id_prestamo)
    {
        $prestamo = $this->obtener($id_prestamo);

        if (!$prestamo || $prestamo['estado_prestamo'] != 'Por entregar') {
            return 'Este préstamo no está pendiente de entrega.';
        }

        $sql = "UPDATE prestamos
                SET fecha_reclamo = NOW(),
                    fecha_limite  = DATE_ADD(NOW(), INTERVAL :horas HOUR),
                    estado        = 'Vigente'
                WHERE id_prestamo = :id";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':horas' => (int) $prestamo['horas_solicitadas'], ':id' => $id_prestamo]);

        // Si estaba Reservado por Turno, ahora pasa a Prestado
        $consulta = $this->db->prepare("UPDATE equipos SET estado_pc = 'Prestado' WHERE serial_pc = :serial");
        $consulta->execute([':serial' => $prestamo['serial_pc']]);

        return null;
    }

    // 7. CANCELAR UNA SOLICITUD EN ESPERA

    // Devuelve true si la canceló, o false si no existe o ya no estaba En espera
    public function cancelar($id_solicitud)
    {
        $sql = "UPDATE solicitudes SET estado = 'Cancelada'
                WHERE id_solicitud = :id AND estado = 'En espera'";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':id' => $id_solicitud]);
        return $consulta->rowCount() > 0;
    }

    // 8. CONSULTAS PARA MOSTRAR EN PANTALLA
    // Un préstamo con los datos del aprendiz y del equipo (o false si no existe)
    public function obtener($id_prestamo)
    {
        $sql = 'SELECT p.id_prestamo, p.estado AS estado_prestamo, p.fecha_asignacion,
                       p.fecha_reclamo, p.fecha_limite,
                       s.id_solicitud, s.documento, s.horas_solicitadas, s.serial_pc,
                       u.nombres_aprendiz, e.codigo_pc, e.marca_pc, e.model_pc
                FROM prestamos p
                JOIN solicitudes s ON s.id_solicitud = p.id_solicitud
                JOIN usuario u     ON u.documento    = s.documento
                JOIN equipos e     ON e.serial_pc    = s.serial_pc
                WHERE p.id_prestamo = :id';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':id' => $id_prestamo]);
        return $consulta->fetch();
    }

    // Lista las solicitudes con su préstamo (si lo tienen). Lo más reciente primero.
    // Si se indica un documento, solo las de ese aprendiz.
    public function listar($documento = '', $limite = 200)
    {
        $sql = 'SELECT s.id_solicitud, s.documento, s.horas_solicitadas, s.fecha_solicitud,
                       s.estado AS estado_solicitud, s.motivo_rechazo,
                       u.nombres_aprendiz, e.serial_pc, e.codigo_pc, e.marca_pc, e.model_pc,
                       p.id_prestamo, p.estado AS estado_prestamo, p.fecha_reclamo, p.fecha_limite,
                       (SELECT COUNT(*) FROM solicitudes s2
                         WHERE s2.serial_pc = s.serial_pc AND s2.estado = \'En espera\'
                           AND (s2.fecha_solicitud < s.fecha_solicitud
                                OR (s2.fecha_solicitud = s.fecha_solicitud AND s2.id_solicitud <= s.id_solicitud))
                       ) AS posicion
                FROM solicitudes s
                JOIN usuario u ON u.documento = s.documento
                JOIN equipos e ON e.serial_pc = s.serial_pc
                LEFT JOIN prestamos p ON p.id_solicitud = s.id_solicitud';

        $parametros = [];
        if ($documento != '') {
            $sql .= ' WHERE s.documento = :documento';
            $parametros[':documento'] = $documento;
        }

        $sql .= ' ORDER BY s.fecha_solicitud DESC, s.id_solicitud DESC LIMIT ' . (int) $limite;

        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    // 9. CORREO AL APRENDIZ

    // Envía el correo con los datos de la solicitud cuando se aprueba (Asignada) o se niega (Rechazada)
    private function notificar($id_solicitud)
    {
        $sql = 'SELECT s.estado, s.motivo_rechazo, s.horas_solicitadas, s.fecha_solicitud,
                       u.nombres_aprendiz, u.documento, u.correo_apre,
                       e.serial_pc, e.codigo_pc, e.marca_pc, e.model_pc
                FROM solicitudes s
                JOIN usuario u ON u.documento = s.documento
                JOIN equipos e ON e.serial_pc = s.serial_pc
                WHERE s.id_solicitud = :id';
        $consulta = $this->db->prepare($sql);
        $consulta->execute([':id' => $id_solicitud]);
        $d = $consulta->fetch();

        if (!$d || ($d['estado'] != 'Asignada' && $d['estado'] != 'Rechazada')) {
            return;
        }

        $texto  = 'Hola ' . $d['nombres_aprendiz'] . ",\n\n";
        $texto .= "Datos de tu solicitud:\n";
        $texto .= '- Solicitud No.: ' . $id_solicitud . "\n";
        $texto .= '- Documento: ' . $d['documento'] . "\n";
        $texto .= '- Equipo: ' . $d['codigo_pc'] . ' (' . $d['marca_pc'] . ' ' . $d['model_pc'] . ")\n";
        $texto .= '- Serial: ' . $d['serial_pc'] . "\n";
        $texto .= '- Horas solicitadas: ' . $d['horas_solicitadas'] . "\n";
        $texto .= '- Fecha de la solicitud: ' . $d['fecha_solicitud'] . "\n";

        if ($d['estado'] == 'Asignada') {
            $asunto = 'Solicitud de equipo APROBADA';
            $texto .= "- Estado: APROBADA\n\n";
            $texto .= 'Tienes ' . HORAS_PARA_RECLAMAR . " hora para reclamar el equipo; si no, la asignación vence.\n";
        } else {
            $asunto = 'Solicitud de equipo NEGADA';
            $texto .= "- Estado: NEGADA\n";
            $texto .= '- Motivo: ' . $d['motivo_rechazo'] . "\n";
        }

        $texto .= "\nCentro de Teletrabajo Barrial";

        enviarCorreo($d['correo_apre'], $asunto, $texto);
    }
}
