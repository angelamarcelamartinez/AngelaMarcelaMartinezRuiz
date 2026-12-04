<?php
function enviarCorreo($destino, $asunto, $mensaje)
{
    $cabeceras  = "From: prestamos@teletrabajo.local\r\n";
    $cabeceras .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $enviado = @mail($destino, $asunto, $mensaje, $cabeceras);

    $registro  = date('Y-m-d H:i:s') . ' | Para: ' . $destino . ' | ' . $asunto;
    $registro .= ' | ' . ($enviado ? 'ENVIADO' : 'NO ENVIADO (revisar configuración de correo)') . "\n";
    $registro .= $mensaje . "\n----------------------------------------\n";
    @file_put_contents('docs/correos.log', $registro, FILE_APPEND);

    return $enviado;
}
