<section class="login-pagina">
    <div class="login-texto">
        <p class="hero-pequeno">CENTRO DE TELETRABAJO BARRIAL</p>
        <h1>Equipos a tiempo, turnos claros.</h1>
        <p>Pide tu equipo, haz la fila y devuélvelo a tiempo desde un solo lugar.</p>
        <div class="hero-estados">
            <?= chip('Disponible') ?>
            <?= chip('Prestado') ?>
            <?= chip('Mantenimiento') ?>
            <?= chip('Reservado por Turno') ?>
        </div>
    </div>

    <div class="tarjeta tarjeta-login">
        <h2>Acceso de aprendiz</h2>
        <p class="ayuda">La primera vez, la contraseña es tu documento.</p>

        <form method="post" action="index.php?controller=usuario&action=validarLogin">
            <label for="documento">Documento</label>
            <input type="text" id="documento" name="documento" required autofocus>

            <label for="clave">Contraseña</label>
            <input type="password" id="clave" name="clave" required>

            <button class="boton boton-ancho" type="submit">Ingresar</button>
        </form>

    </div>
</section>
