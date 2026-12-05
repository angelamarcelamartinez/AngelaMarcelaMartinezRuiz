<div class="contenedor">
    <h2 class="titulo">Mi préstamo</h2>
    <p class="ayuda">
        <?= e($usuario['nombres_aprendiz']) ?> · Ficha <?= e($usuario['ficha']) ?> · <?= e($usuario['nom_forma']) ?>
    </p>

    <div class="tarjeta tarjeta-centro">
        <h3>Pedir un equipo</h3>

        <form method="post" action="index.php?controller=prestamo&action=guardarSolicitud">
            <label for="serial">Equipo de cómputo</label>
            <select id="serial" name="serial" required>
                <option value="">Selecciona un equipo</option>
                <?php foreach ($equipos as $eq): ?>
                    <option value="<?= e($eq['serial_pc']) ?>">
                        <?= e($eq['codigo_pc']) ?> · <?= e($eq['nombre_tipo']) ?> <?= e($eq['marca_pc']) ?> <?= e($eq['model_pc']) ?>
                        (<?= e($eq['estado_pc']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="ayuda">
                Si el equipo está Disponible, se te asigna. Si está ocupado, entras a su fila de espera.
            </p>

            <label for="horas">Horas de préstamo (1 a <?= HORAS_MAXIMAS ?>)</label>
            <input type="number" id="horas" name="horas" min="1" max="<?= HORAS_MAXIMAS ?>" value="2" required>

            <button class="boton boton-ancho" type="submit">Solicitar equipo</button>
        </form>
    </div>

    <h3 class="subtitulo">Mis últimas solicitudes</h3>

    <?php if (count($misSolicitudes) == 0): ?>
        <p class="ayuda">Todavía no has hecho solicitudes.</p>
    <?php else: ?>
        <table class="tabla">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Equipo</th>
                    <th>Horas</th>
                    <th>Solicitud</th>
                    <th>Préstamo</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($misSolicitudes as $s): ?>
                    <tr>
                        <td><?= e($s['fecha_solicitud']) ?></td>
                        <td><?= e($s['codigo_pc']) ?> · <?= e($s['marca_pc']) ?> <?= e($s['model_pc']) ?></td>
                        <td><?= e($s['horas_solicitadas']) ?></td>
                        <td><?= chip($s['estado_solicitud']) ?></td>
                        <td><?= $s['estado_prestamo'] ? chip($s['estado_prestamo']) : '—' ?></td>
                        <td>
                            <?php if ($s['estado_solicitud'] == 'En espera'): ?>
                                Posición en la fila: <?= e($s['posicion']) ?>
                            <?php elseif ($s['estado_solicitud'] == 'Rechazada'): ?>
                                <?= e($s['motivo_rechazo']) ?>
                            <?php elseif ($s['estado_prestamo'] == 'Por entregar'): ?>
                                Reclámalo antes de 1 hora
                            <?php elseif ($s['estado_prestamo'] == 'Vigente'): ?>
                                Devolver antes de <?= e($s['fecha_limite']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
