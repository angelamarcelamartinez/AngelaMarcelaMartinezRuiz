<div class="contenedor">
    <h2 class="titulo">Edición de un aprendiz</h2>

    <div class="tarjeta tarjeta-centro">
        <form method="post" action="index.php?controller=usuario&action=actualizar">
            <label>Documento</label>
            <input type="text" value="<?= e($usuario['documento']) ?>" disabled>
            <input type="hidden" name="documento" value="<?= e($usuario['documento']) ?>">

            <label for="nombres">Nombres</label>
            <input type="text" id="nombres" name="nombres" maxlength="100" value="<?= e($usuario['nombres_aprendiz']) ?>" required>

            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" maxlength="100" value="<?= e($usuario['correo_apre']) ?>" required>

            <label for="tel">Teléfono</label>
            <input type="text" id="tel" name="tel" maxlength="15" value="<?= e($usuario['tel_apre']) ?>" required>

            <label for="ficha">Ficha</label>
            <select id="ficha" name="ficha">
                <?php foreach ($fichas as $f): ?>
                    <option value="<?= e($f['ficha_forma']) ?>" <?= ($f['ficha_forma'] == $usuario['ficha']) ? 'selected' : '' ?>>
                        <?= e($f['ficha_forma']) ?> · <?= e($f['nom_forma']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="boton boton-ancho" type="submit">Guardar cambios</button>
            <a class="boton boton-borde boton-ancho" href="index.php?controller=usuario&action=listar">Cancelar</a>
        </form>
    </div>
</div>
