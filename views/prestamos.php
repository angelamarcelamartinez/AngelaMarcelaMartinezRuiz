<div class="contenedor">
    <h2 class="titulo">Préstamos y solicitudes</h2>

    <?php if (count($prestamos) == 0): ?>
        <p class="ayuda">Todavía no hay solicitudes.</p>
    <?php else: ?>
        <table class="tabla">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Aprendiz</th>
                    <th>Equipo</th>
                    <th>Horas</th>
                    <th>Solicitud</th>
                    <th>Préstamo</th>
                    <th>Fecha límite</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prestamos as $p): ?>
                    <tr>
                        <td><?= e($p['fecha_solicitud']) ?></td>
                        <td><?= e($p['nombres_aprendiz']) ?><br><small><?= e($p['documento']) ?></small></td>
                        <td><?= e($p['codigo_pc']) ?> · <?= e($p['marca_pc']) ?></td>
                        <td><?= e($p['horas_solicitadas']) ?></td>
                        <td>
                            <?= chip($p['estado_solicitud']) ?>
                            <?php if ($p['estado_solicitud'] == 'En espera'): ?>
                                <br><small>Fila: puesto <?= e($p['posicion']) ?></small>
                            <?php elseif ($p['estado_solicitud'] == 'Rechazada'): ?>
                                <br><small><?= e($p['motivo_rechazo']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= $p['estado_prestamo'] ? chip($p['estado_prestamo']) : '—' ?></td>
                        <td><?= $p['fecha_limite'] ? e($p['fecha_limite']) : '—' ?></td>
                        <td class="acciones">
                            <?php if ($p['estado_solicitud'] == 'En espera'): ?>
                                <form method="post" action="index.php?controller=prestamo&action=cancelar" class="en-linea confirmar"
                                      data-mensaje="¿Cancelar esta solicitud?">
                                    <input type="hidden" name="id_solicitud" value="<?= e($p['id_solicitud']) ?>">
                                    <button class="boton boton-peligro boton-chico" type="submit">Cancelar</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($p['estado_prestamo'] == 'Por entregar'): ?>
                                <form method="post" action="index.php?controller=prestamo&action=entregar" class="en-linea">
                                    <input type="hidden" name="id_prestamo" value="<?= e($p['id_prestamo']) ?>">
                                    <button class="boton boton-chico" type="submit">Registrar entrega</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($p['estado_prestamo'] == 'Vigente'): ?>
                                <a class="boton boton-chico"
                                   href="index.php?controller=prestamo&action=devolver&id_prestamo=<?= e($p['id_prestamo']) ?>">Devolver</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
