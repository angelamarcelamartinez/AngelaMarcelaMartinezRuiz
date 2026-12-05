<?php 
// Formulario para registrar la devolución de un equipo.
// La variable $prestamo la manda PrestamoController::devolver() con los datos del préstamo. ?>
<div class="contenedor">
    <h2 class="titulo">Registro de la devolución</h2>

    <div class="tarjeta tarjeta-centro">
        <?php // Datos del préstamo, solo para mostrar (e() protege el texto) ?>
        <p><strong>Aprendiz:</strong> <?= e($prestamo['nombres_aprendiz']) ?> (<?= e($prestamo['documento']) ?>)</p>
        <p><strong>Equipo:</strong> <?= e($prestamo['codigo_pc']) ?> · <?= e($prestamo['marca_pc']) ?> <?= e($prestamo['model_pc']) ?></p>
        <p><strong>Entregado:</strong> <?= e($prestamo['fecha_reclamo']) ?></p>
        <p><strong>Fecha límite:</strong> <?= e($prestamo['fecha_limite']) ?></p>
        <p class="ayuda">Si se devuelve después de la fecha límite se genera una multa automáticamente.</p>

        <?php // Al enviar, los datos van por POST a PrestamoController::guardarDevolucion() ?>
        <form method="post" action="index.php?controller=prestamo&action=guardarDevolucion">
            <?php // Campo oculto: lleva el id del préstamo para saber cuál se está devolviendo ?>
            <input type="hidden" name="id_prestamo" value="<?= e($prestamo['id_prestamo']) ?>">

            <?php // Las tres condiciones son las que acepta la base de datos ?>
            <label for="condicion">Condición del equipo</label>
            <select id="condicion" name="condicion" required>
                <option value="Bueno">Bueno</option>
                <option value="Con daño">Con daño</option>
                <option value="Incompleto">Incompleto</option>
            </select>

            <?php // Texto libre, no es obligatorio. Máximo 200 caracteres. ?>
            <label for="observaciones">Observaciones (opcional)</label>
            <textarea id="observaciones" name="observaciones" rows="3" maxlength="200"></textarea>

            <button class="boton boton-ancho" type="submit">Registrar devolución</button>
            <?php // Cancelar: vuelve a la lista de préstamos sin guardar nada ?>
            <a class="boton boton-borde boton-ancho" href="index.php?controller=prestamo&action=listar">Cancelar</a>
        </form>
    </div>
</div>