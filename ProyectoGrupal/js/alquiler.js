
function seleccionarSucursalDelVehiculo() {
    let vehiculo = document.getElementById("vehiculo");
    let sucursal = document.getElementById("sucursalSalida");
    if (!vehiculo || !sucursal) {
        return;
    }
    let opcion = vehiculo.options[vehiculo.selectedIndex];
    let idSucursal = opcion ? opcion.getAttribute("data-sucursal") : "";
    if (idSucursal) {
        sucursal.value = idSucursal;
    }
}

function seleccionarVehiculo(idVehiculo) {
    document.getElementById("vehiculo").value = idVehiculo;
    seleccionarSucursalDelVehiculo();
}

document.addEventListener("DOMContentLoaded", function () {
    let vehiculo = document.getElementById("vehiculo");
    if (vehiculo) {
        vehiculo.addEventListener("change", seleccionarSucursalDelVehiculo);
    }
});

function validarReserva() {

    let nombre = document.getElementById("nombre").value;
    let correo = document.getElementById("correo").value;
    let vehiculo = document.getElementById("vehiculo").value;

    let sucursalSalida = document.getElementById("sucursalSalida").value;
    let fechaInicio = document.getElementById("fechaInicio").value;
    let horaInicio = document.getElementById("horaInicio").value;

    let sucursalEntrega = document.getElementById("sucursalEntrega").value;
    let fechaFin = document.getElementById("fechaFin").value;
    let horaFin = document.getElementById("horaFin").value;

    if (nombre == "" || correo == "" || vehiculo == "" ||
        sucursalSalida == "" || fechaInicio == "" || horaInicio == "" ||
        sucursalEntrega == "" || fechaFin == "" || horaFin == "") {

        alert(typeof MENSAJES_RESERVA !== "undefined" ? MENSAJES_RESERVA.campos : "Debe completar todos los campos del formulario.");
        return false;
    }

    let fechaActual = new Date();
    let recogida = new Date(fechaInicio + "T" + horaInicio);
    let devolucion = new Date(fechaFin + "T" + horaFin);

    if (recogida < fechaActual) {

        alert(typeof MENSAJES_RESERVA !== "undefined" ? MENSAJES_RESERVA.pasado : "La fecha y hora de recogida no pueden ser anteriores a las actuales.");
        return false;
    }

    if (devolucion <= recogida) {

        alert(typeof MENSAJES_RESERVA !== "undefined" ? MENSAJES_RESERVA.orden : "La fecha y hora de devolución deben ser posteriores a la recogida.");
        return false;
    }

    return true;
}
