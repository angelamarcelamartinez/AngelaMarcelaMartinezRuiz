<?php 
// Muestra la tabla de multas y permite registrar el pago de las pendientes.
// La variable $multas la manda PrestamoController::multas() con los datos de la base de datos. ?>
<div class="contenedor">
    <h2 class="titulo">Control de multas</h2>

    <?php // Recordatorio de las tarifas. Los valores salen de las constantes de config/config.php.
    // number_format() pone los puntos de los miles (2000 -> 2.000) ?>
    <p class="ayuda">
        Cada hora o fracción de retraso cuesta $<?= number_format(VALOR_HORA_SEMANA, 0, ',', '.') ?> de lunes a viernes
        y $<?= number_format(VALOR_HORA_FIN_SEMANA, 0, ',', '.') ?> sábado y domingo.
    </p>

    <?php // Si no hay multas mostramos un aviso; si hay, mostramos la tabla ?>
    <?php if (count($multas) == 0): ?>
        <p class="ayuda">No hay multas registradas.</p>
    <?php else: ?>
        <table class="tabla">
            <?php // Fila de títulos de la tabla ?>
            <thead>
                <tr>
                    <th>Aprendiz</th>
                    <th>Equipo</th>
                    <th>Devuelto</th>
                    <th>Horas de semana</th>
                    <th>Horas de fin de semana</th>
                    <th>Valor total</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php // Una fila por cada multa. e() evita que se ejecute código escrito en un campo ?>
                <?php foreach ($multas as $m): ?>
                    <tr>
                        <td><?= e($m['nombres_aprendiz']) ?><br><small><?= e($m['documento']) ?></small></td>
                        <td><?= e($m['codigo_pc']) ?></td>
                        <td><?= e($m['fecha_devolucion']) ?></td>
                        <td><?= e($m['horas_semana']) ?></td>
                        <td><?= e($m['horas_fin_semana']) ?></td>
                        <td>$<?= number_format($m['valor_total'], 0, ',', '.') ?></td>
                        <?php // chip() dibuja la etiqueta de color según el estado (Pendiente o Pagada) ?>
                        <td><?= chip($m['estado']) ?></td>
                        <td class="acciones">
                            <?php // Solo las multas pendientes tienen el botón de pago ?>
                            <?php if ($m['estado'] == 'Pendiente'): ?>
                                <?php // La clase "confirmar" hace que main.js pregunte antes de enviar el formulario.
                                // data-mensaje es el texto de esa pregunta. ?>
                                <form method="post" action="index.php?controller=prestamo&action=pagarMulta" class="en-linea confirmar"
                                      data-mensaje="¿Marcar la multa como pagada?">
                                    <?php // Campo oculto: lleva el id de la multa que se va a pagar ?>
                                    <input type="hidden" name="id_multa" value="<?= e($m['id_multa']) ?>">
                                    <button class="boton boton-chico" type="submit">Registrar pago</button>
                                </form>
                            <?php else: ?>
                                <?php // Si ya está pagada, mostramos la fecha del pago ?>
                                Pagada el <?= e($m['fecha_pago']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>