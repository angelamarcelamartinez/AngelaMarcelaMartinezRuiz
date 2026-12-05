<?php
// Aquí se hace el envío de correos al aprendiz (ya sea que la solicitud se apruebe o no).
// Además de enviar el correo, guarda una copia en otros/correos.log para poder comprobar
// lo que se envió aunque XAMPP no tenga el correo configurado (Esta mejor explicado en el manual de instalacion ).

// $destino = correo del aprendiz, $asunto = título del correo, $mensaje = texto del correo.
// Devuelve true si el servidor aceptó el correo y false si no.
function enviarCorreo($destino, $asunto, $mensaje)
{
    // Cabeceras del correo: quién lo envía y que el texto es normal (con tildes y ñ)
    $cabeceras  = "From: prestamos@teletrabajo.local\r\n";
    $cabeceras .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // mail() es la función que envía el correo.
    $enviado = @mail($destino, $asunto, $mensaje, $cabeceras);

    // línea para el registro: fecha y hora, para quién, asunto y si salió o no
    $registro  = date('Y-m-d H:i:s') . ' | Para: ' . $destino . ' | ' . $asunto;
    $registro .= ' | ' . ($enviado ? 'ENVIADO' : 'NO ENVIADO (revisar configuración de correo)') . "\n";

    $registro .= $mensaje . "\n----------------------------------------\n";

    // Guardamos el registro al final del archivo otros/correos.log (FILE_APPEND = no borrar lo anterior).
    // La ruta debe coincidir con el nombre de la carpeta: "otros".
    @file_put_contents('otros/correos.log', $registro, FILE_APPEND);

    return $enviado;
}
