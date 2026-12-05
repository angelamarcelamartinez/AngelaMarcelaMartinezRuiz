// Pide confirmación antes de enviar los formularios que tienen la clase "confirmar"
// (por ejemplo: eliminar un equipo). El texto de la pregunta está en data-mensaje.

var formularios = document.querySelectorAll('form.confirmar');

for (var i = 0; i < formularios.length; i++) {
    formularios[i].addEventListener('submit', function (evento) {
        var pregunta = this.getAttribute('data-mensaje');

        if (!confirm(pregunta)) {
            evento.preventDefault(); // el usuario dijo que no: no se envía
        }
    });
}
