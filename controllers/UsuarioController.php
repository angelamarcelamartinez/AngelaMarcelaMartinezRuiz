<?php
class UsuarioController
{
    public function cargar ()
    {
        require 'views/menus/header.php';
        echo '<h2>Cargar usuarios</h2>';
        require 'views/menus/footer.php';
    }
}