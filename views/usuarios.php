<div class="contenedor">
    <h2 class="titulo">Gestión de aprendices</h2>

    <p>
        <a class="boton" href="index.php?controller=usuario&action=cargarCsv">Cargar aprendices desde el CSV</a>
    </p>

    <table class="tabla">
        <thead>
            <tr>
                <th>Documento</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Teléfono</th>
                <th>Ficha</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?= e($u['documento']) ?></td>
                    <td><?= e($u['nombres_aprendiz']) ?></td>
                    <td><?= e($u['correo_apre']) ?></td>
                    <td><?= e($u['tel_apre']) ?></td>
                    <td><?= e($u['ficha']) ?> · <?= e($u['nom_forma']) ?></td>
                    <td><?= chip($u['estado_apre']) ?></td>
                    <td class="acciones">
                        <a class="boton boton-borde boton-chico"
                           href="index.php?controller=usuario&action=editar&documento=<?= urlencode($u['documento']) ?>">Editar</a>

                        <form method="post" action="index.php?controller=usuario&action=cambiarEstado" class="en-linea">
                            <input type="hidden" name="documento" value="<?= e($u['documento']) ?>">
                            <?php if ($u['estado_apre'] == 'Activo'): ?>
                                <input type="hidden" name="estado" value="Inactivo">
                                <button class="boton boton-peligro boton-chico" type="submit">Inactivar</button>
                            <?php else: ?>
                                <input type="hidden" name="estado" value="Activo">
                                <button class="boton boton-chico" type="submit">Activar</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
