<div class="contenedor">
    <h2 class="titulo">Carga de aprendices desde un archivo CSV</h2>

    <div class="tarjeta tarjeta-centro">
        <p class="ayuda">
            Selecciona un archivo .csv separado por punto y coma (;) con estas columnas:
        </p>
        <p class="formato">documento ; nombres_aprendiz ; correo_apre ; tel_apre ; id_rol ; estado_apre ; ficha</p>

        <p><a href="otros/usuario.csv" download="plantilla_usuarios.csv">Descargar plantilla CSV</a></p>

        <form method="post" action="index.php?controller=usuario&action=subirCsv" enctype="multipart/form-data">
            <label for="archivo">Archivo CSV</label>
            <input type="file" id="archivo" name="archivo" accept=".csv" required>

            <button class="boton boton-ancho" type="submit">Subir y crear usuarios</button>
        </form>

        <p class="ayuda">
            La contraseña inicial de cada aprendiz es su documento; el sistema le pedirá cambiarla al ingresar.
        </p>
    </div>

    <?php if ($resultado !== null): ?>
        <div class="tarjeta tarjeta-centro resultado">
            <p class="mensaje-ok">Usuarios creados: <?= $resultado['creados'] ?></p>

            <?php if (count($resultado['errores']) > 0): ?>
                <p class="mensaje-error">Filas con problemas: <?= count($resultado['errores']) ?></p>
                <ul class="lista-errores">
                    <?php foreach ($resultado['errores'] as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <p class="ayuda ayuda-centro">
        <a href="index.php?controller=usuario&action=listar">Volver</a>
    </p>
</div>
