<?php
// Muestra el formulario para crear una ficha y la tabla con las fichas que ya existen.
// Los datos $niveles, $ambientes y $fichas los manda FichaController::listar(). ?>
<div class="contenedor">
    <h2 class="titulo">Fichas de formación</h2>

    <?php // ---------- FORMULARIO PARA CREAR UNA FICHA ---------- ?>
    <div class="tarjeta tarjeta-centro">
        <h3>Nueva ficha</h3>
        <p class="ayuda">Las fichas deben existir antes de cargar los aprendices desde el CSV.</p>

        <?php // Al pulsar el botón, los datos se envían por POST a FichaController::guardar() ?>
        <form method="post" action="index.php?controller=ficha&action=guardar">
            <?php // "name" es el nombre con el que el controlador recibe el dato: $_POST['ficha'] ?>
            <label for="ficha">Número de ficha</label>
            <input type="text" id="ficha" name="ficha" maxlength="10" required>

            <label for="nombre">Programa de formación</label>
            <input type="text" id="nombre" name="nombre" maxlength="100" required>

            <?php // Desplegable de niveles: se llena con los registros de la tabla niveles_formacion ?>
            <label for="nivel">Nivel de formación</label>
            <select id="nivel" name="nivel" required>
                <option value="">Selecciona un nivel</option>
                <?php foreach ($niveles as $n): ?>
                    <?php // value = el id que se guarda; el texto es lo que ve el usuario (e() protege el texto) ?>
                    <option value="<?= $n['id_nivel_forma'] ?>"><?= e($n['nombre_nivel']) ?></option>
                <?php endforeach; ?>
            </select>

            <?php // La jornada solo puede ser una de estas tres, igual que en la base de datos ?>
            <label for="jornada">Jornada</label>
            <select id="jornada" name="jornada" required>
                <option value="">Selecciona una jornada</option>
                <option value="Mañana">Mañana</option>
                <option value="Tarde">Tarde</option>
                <option value="Noche">Noche</option>
            </select>

            <?php // Desplegable de ambientes: se llena con la tabla ambientes ?>
            <label for="ambiente">Ambiente</label>
            <select id="ambiente" name="ambiente" required>
                <option value="">Selecciona un ambiente</option>
                <?php foreach ($ambientes as $a): ?>
                    <option value="<?= $a['id_ambiente'] ?>"><?= e($a['nombre_ambiente']) ?></option>
                <?php endforeach; ?>
            </select>

            <button class="boton boton-ancho" type="submit">Crear ficha</button>
        </form>
    </div>

    <h3 class="subtitulo">Fichas registradas</h3>

    <?php // Si no hay fichas mostramos un aviso; si hay, mostramos la tabla ?>
    <?php if (count($fichas) == 0): ?>
        <p class="ayuda">Todavía no hay fichas.</p>
    <?php else: ?>
        <table class="tabla">
            <?php // Fila de títulos de la tabla ?>
            <thead>
                <tr>
                    <th>Ficha</th>
                    <th>Programa</th>
                    <th>Nivel</th>
                    <th>Jornada</th>
                    <th>Ambiente</th>
                </tr>
            </thead>
            <tbody>
                <?php // Una fila por cada ficha; e() evita que se ejecute código escrito en un campo ?>
                <?php foreach ($fichas as $f): ?>
                    <tr>
                        <td><?= e($f['ficha_forma']) ?></td>
                        <td><?= e($f['nom_forma']) ?></td>
                        <td><?= e($f['nombre_nivel']) ?></td>
                        <td><?= e($f['jornada_forma']) ?></td>
                        <td><?= e($f['nombre_ambiente']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>