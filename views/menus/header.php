<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Préstamo de Equipos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<header class="barra">
    <div class="marca">
        <strong>Préstamo de Equipos</strong>
        <span>Centro de Teletrabajo Barrial</span>
    </div>

    <?php if (isset($_SESSION['documento'])): ?>
        <nav class="menu">
            <a class="<?= menuActivo('prestamo', ['solicitar', 'guardarSolicitud']) ?>" href="index.php?controller=prestamo&action=solicitar">Inicio</a>
            <a class="<?= menuActivo('equipo', ['listar', 'formulario', 'editar']) ?>" href="index.php?controller=equipo&action=listar">Equipos</a>
            <a class="<?= menuActivo('prestamo', ['listar', 'devolver']) ?>" href="index.php?controller=prestamo&action=listar">Préstamos</a>
            <a class="<?= menuActivo('prestamo', ['multas']) ?>" href="index.php?controller=prestamo&action=multas">Multas</a>
            <a class="<?= menuActivo('usuario', ['listar', 'editar', 'cargarCsv', 'subirCsv']) ?>" href="index.php?controller=usuario&action=listar">Usuarios</a>
            <a class="<?= menuActivo('ficha', ['listar']) ?>" href="index.php?controller=ficha&action=listar">Fichas</a>
        </nav>

        <div class="sesion">
            <span class="sesion-nombre"><?= e($_SESSION['nombres']) ?></span>
            <small>Aprendiz · <a href="index.php?controller=usuario&action=salir">Salir</a></small>
        </div>
    <?php endif; ?>
</header>

<main>

<?php if (isset($_SESSION['mensaje'])): ?>
    <div class="contenedor">
        <p class="aviso aviso-<?= e($_SESSION['mensaje']['tipo']) ?>"><?= e($_SESSION['mensaje']['texto']) ?></p>
    </div>
    <?php unset($_SESSION['mensaje']); ?>
<?php endif; ?>
