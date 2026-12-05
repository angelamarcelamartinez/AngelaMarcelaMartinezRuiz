<div class="contenedor">
    <h2 class="titulo">Listado de equipos</h2>

    <!-- Filtros: se envían por GET y el controlador los usa para filtrar -->
    <form method="get" action="index.php" class="filtros">
        <input type="hidden" name="controller" value="equipo">
        <input type="hidden" name="action" value="listar">

        <input type="text" name="serial" placeholder="Serial o código" value="<?= e($_GET['serial'] ?? '') ?>">
        <input type="text" name="tipo" placeholder="Tipo" value="<?= e($_GET['tipo'] ?? '') ?>">
        <input type="text" name="marca" placeholder="Marca" value="<?= e($_GET['marca'] ?? '') ?>">

        <select name="estado">
            <option value="">Todos los estados</option>
            <?php foreach (['Disponible', 'Prestado', 'Mantenimiento', 'Reservado por Turno'] as $estado): ?>
                <option value="<?= $estado ?>" <?= (($_GET['estado'] ?? '') == $estado) ? 'selected' : '' ?>><?= $estado ?></option>
            <?php endforeach; ?>
        </select>

        <button class="boton" type="submit">Filtrar</button>
        <a class="boton boton-borde" href="index.php?controller=equipo&action=listar">Limpiar</a>
        <a class="boton boton-derecha" href="index.php?controller=equipo&action=formulario">Nuevo equipo</a>
    </form>

    <?php if (count($equipos) == 0): ?>
        <p class="ayuda">No hay equipos con esos filtros.</p>
    <?php endif; ?>

    <div class="rejilla">
        <?php foreach ($equipos as $eq): ?>
            <div class="tarjeta tarjeta-equipo">
                <div class="tarjeta-fila">
                    <strong><?= e($eq['codigo_pc']) ?></strong>
                    <?= chip($eq['estado_pc']) ?>
                </div>
                <h3><?= e($eq['nombre_tipo']) ?> <?= e($eq['marca_pc']) ?></h3>
                <p>Serial: <?= e($eq['serial_pc']) ?></p>
                <p>Modelo: <?= e($eq['model_pc']) ?></p>
                <p>Ambiente: <?= e($eq['nombre_ambiente']) ?></p>

                <div class="acciones">
                    <a class="boton boton-borde boton-chico"
                       href="index.php?controller=equipo&action=editar&serial=<?= urlencode($eq['serial_pc']) ?>">Editar</a>

                    <form method="post" action="index.php?controller=equipo&action=eliminar"
                          class="en-linea confirmar" data-mensaje="¿Eliminar el equipo <?= e($eq['codigo_pc']) ?>?">
                        <input type="hidden" name="serial" value="<?= e($eq['serial_pc']) ?>">
                        <button class="boton boton-peligro boton-chico" type="submit">Eliminar</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
