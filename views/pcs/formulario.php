<?php
// Este formulario sirve para crear un equipo ($equipo es null) y para editarlo ($equipo trae sus datos)
$editando = ($equipo !== null);
?>
<div class="contenedor">
    <h2 class="titulo"><?= $editando ? 'Edición de un equipo' : 'Nuevo equipo' ?></h2>

    <div class="tarjeta tarjeta-centro">
        <form method="post"
              action="index.php?controller=equipo&action=<?= $editando ? 'actualizar' : 'guardar' ?>">

            <label for="serial">Serial</label>
            <?php if ($editando): ?>
                <input type="text" id="serial" value="<?= e($equipo['serial_pc']) ?>" disabled>
                <input type="hidden" name="serial" value="<?= e($equipo['serial_pc']) ?>">
            <?php else: ?>
                <input type="text" id="serial" name="serial" maxlength="50" required>
            <?php endif; ?>

            <label for="codigo">Código</label>
            <input type="text" id="codigo" name="codigo" maxlength="20" required
                   value="<?= $editando ? e($equipo['codigo_pc']) : '' ?>">

            <label for="tipo">Tipo de equipo</label>
            <select id="tipo" name="tipo" required>
                <option value="">Selecciona un tipo</option>
                <?php foreach ($tipos as $t): ?>
                    <option value="<?= $t['id_tipo_pc'] ?>"
                        <?= ($editando && $equipo['id_tipo_pc'] == $t['id_tipo_pc']) ? 'selected' : '' ?>>
                        <?= e($t['nombre_tipo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="marca">Marca</label>
            <input type="text" id="marca" name="marca" maxlength="40" required
                   value="<?= $editando ? e($equipo['marca_pc']) : '' ?>">

            <label for="modelo">Modelo</label>
            <input type="text" id="modelo" name="modelo" maxlength="60" required
                   value="<?= $editando ? e($equipo['model_pc']) : '' ?>">

            <label for="ambiente">Ambiente</label>
            <select id="ambiente" name="ambiente" required>
                <option value="">Selecciona un ambiente</option>
                <?php foreach ($ambientes as $a): ?>
                    <option value="<?= $a['id_ambiente'] ?>"
                        <?= ($editando && $equipo['id_ambiente'] == $a['id_ambiente']) ? 'selected' : '' ?>>
                        <?= e($a['nombre_ambiente']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($editando): ?>
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <?php
                    // Solo se puede escoger Disponible o Mantenimiento. Prestado y
                    // Reservado por Turno los maneja el sistema: se muestran, pero no se escogen.
                    $opciones = ['Disponible', 'Mantenimiento'];
                    if (!in_array($equipo['estado_pc'], $opciones)) {
                        array_unshift($opciones, $equipo['estado_pc']);
                    }
                    foreach ($opciones as $op): ?>
                        <option value="<?= e($op) ?>" <?= ($equipo['estado_pc'] == $op) ? 'selected' : '' ?>><?= e($op) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button class="boton boton-ancho" type="submit">Guardar</button>
            <a class="boton boton-borde boton-ancho" href="index.php?controller=equipo&action=listar">Cancelar</a>
        </form>
    </div>
</div>
