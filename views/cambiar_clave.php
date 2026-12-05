<div class="contenedor">
    <h2 class="titulo">Cambio de la contraseña inicial</h2>

    <div class="tarjeta tarjeta-centro">
        <p class="ayuda">
            Es tu primer ingreso. Por seguridad debes cambiar la contraseña antes de usar el sistema
            (mínimo 6 caracteres y diferente a tu documento).
        </p>

        <form method="post" action="index.php?controller=usuario&action=guardarClave">
            <label for="nueva">Contraseña nueva</label>
            <input type="password" id="nueva" name="nueva" required minlength="6">

            <label for="confirmar">Confirmar contraseña</label>
            <input type="password" id="confirmar" name="confirmar" required minlength="6">

            <button class="boton boton-ancho" type="submit">Guardar contraseña</button>
        </form>
    </div>
</div>
