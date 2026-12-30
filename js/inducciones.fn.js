/* =========================================================
   CONFIGURACIÓN
========================================================= */
const API = {
    consultar: '../api/clbr.php',
    inducciones: '../web/rutas.php?ruta=inducciones_asignadas',
    progreso: '../web/rutas.php?ruta=guardar_progreso_induccion',
    preguntas: '../web/rutas.php?ruta=cargar_preguntas_induccion',
    respuestas: '../web/rutas.php?ruta=cargar_respuestas_induccion',
    guardar: '../web/rutas.php?ruta=guardar_respuestas_induccion'
};

let colaborador = null;
let inducciones = [];
let induccionActual = null;
let preguntasActuales = [];
let iduccion_p = [];


/* =========================================================
   UTILIDADES
========================================================= */
function escapeHtml(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, function (caracter) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[caracter];
    });
}
 // comentario 
function mostrarPantalla(id) {
    $('main section').addClass('hidden');
    $('#' + id).removeClass('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function mostrarMensaje(contenedor, tipo, texto) {
    $(contenedor).html(
        `<div class="alert alert-${tipo} py-2 small mb-0" role="alert">${escapeHtml(texto)}</div>`
    );
}

function limpiarMensajes() {
    $('#mensajeLogin, #mensajeInducciones, #mensajeEvaluacion').empty();
}

function estadoNormalizado(item) {
    return String(item.estado || item.est || 'PENDIENTE')
        .toUpperCase()
        .trim();
}


function esCompletada(item) {

    // Estado 1 = Terminado
    if (Number(item.id_est_in) === 1) {
        return true;
    }

    return [
        'TERMINADO',
        'COMPLETADA',
        'APROBADA',
        'FINALIZADA',
        'EJECUTADA'
    ].includes(estadoNormalizado(item));
}

function esBloqueada(item) {
    return estadoNormalizado(item) === 'BLOQUEADA';
}

function esMultiple(pregunta) {
    return Number(pregunta.cantidad_correctas) > 1;
}

/* =========================================================
   IDENTIFICACIÓN Y CONSULTA
========================================================= */
$('#formCI').on('submit', function (e) {

    e.preventDefault();
    limpiarMensajes();

    const ci = $('#ci').val().trim();

    if (!/^\d{10}$/.test(ci)) {
        mostrarMensaje(
            '#mensajeLogin',
            'warning',
            'Ingresa una cédula de 10 dígitos.'
        );
        return;
    }

    const $boton = $('#btnConsultar');

    $boton.prop('disabled', true).html(
        '<span class="spinner-border spinner-border-sm me-2"></span>Consultando...'
    );

    $.ajax({
        url: API.consultar,
        type: 'POST',
        dataType: 'json',
        data: { ci: ci }

    }).done(function (r) {

        console.log('Colaborador:', r);

        if (!r || r.err) {
            mostrarMensaje(
                '#mensajeLogin',
                'warning',
                r?.msg || 'No se encontraron inducciones asignadas.'
            );
            return;
        }
        colaborador = r.data || {
            ci: ci,
            nombre: 'Colaborador'
        };

        colaborador.ci = ci;
        colaborador.nombre = colaborador.nm || 'Colaborador';

        $('#navNombre').text(colaborador.nombre);
        $('#userNavbar').removeClass('hidden');
        $('#nombreColaborador').text(colaborador.nombre);

        buscar_inducciones_ss();

        mostrarPantalla('pantallaInducciones');

    }).fail(function (xhr) {

        console.error(xhr.responseText);

        mostrarMensaje(
            '#mensajeLogin',
            'danger',
            'No fue posible consultar las inducciones. Intenta nuevamente.'
        );

    }).always(function () {

        $boton.prop('disabled', false).html(
            'Consultar mis inducciones <i class="bi bi-arrow-right ms-2"></i>'
        );

    });

});


/* =========================================================
   PANEL DE INDUCCIONES
========================================================= */
function buscar_inducciones_ss() {

    $.ajax({
        url: API.inducciones,
        type: 'POST',
        dataType: 'json'

    }).done(function (r) {

        console.log('Inducciones:', r);

        if (!Array.isArray(r)) {

            if (r?.err) {
                mostrarMensaje(
                    '#mensajeInducciones',
                    'danger',
                    r.msg || 'No fue posible consultar las inducciones.'
                );
            }

            return;
        }

        iduccion_p = r;

        $('#listaInducciones').empty();

        if (!r.length) {

            $('#listaInducciones').html(`
                <div class="col-12 text-center py-5">
                    <i class="bi bi-check-circle text-success fs-1"></i>
                    <h5 class="mt-3 fw-bold">¡Todo completado!</h5>
                    <p class="text-muted">
                        No tienes inducciones pendientes por realizar.
                    </p>
                </div>
            `);

            return;
        }

        let html = '';

        r.forEach(function (item, index) {

            let color = '';

            switch (parseInt(item.id_est_in)) {
                case 1: color = 'success'; break;
                case 2: color = 'warning'; break;
                case 3: color = 'primary'; break;
                case 4: color = 'info'; break;
                default: color = 'dark'; break;
            }

            const bloqueada = index > 0 && !esCompletada(r[index - 1]);

            html += `
                <div class="col-md-6 col-lg-4">
                    <article class="induction-card ${bloqueada ? 'induction-locked' : ''}">

                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="induction-number">${index + 1}</div>

                            ${bloqueada
                                ? `<span class="badge text-bg-secondary status-badge">
                                        <i class="bi bi-lock-fill me-1"></i> BLOQUEADA
                                   </span>`
                                : `<span class="badge text-bg-${color} status-badge">
                                        ${escapeHtml(item.est || 'Sin estado')}
                                   </span>`
                            }
                        </div>

                        <h3 class="induction-title mb-2">
                            ${escapeHtml(item.induc)}
                        </h3>

                        <p class="induction-description mb-3">
                            ${escapeHtml(item.pro || 'Capacitación asignada por la empresa.')}
                        </p>

                        <div class="d-flex justify-content-end">
                            ${bloqueada
                                ? `<button type="button" class="btn btn-sm btn-outline-secondary" disabled>
                                        <i class="bi bi-lock me-1"></i> Bloqueada
                                   </button>`
                                : esCompletada(item)
                                    ? `<button type="button" class="btn btn-sm btn-outline-success" disabled>
                                            <i class="bi bi-check-circle me-1"></i> Completada
                                       </button>`
                                    : `<button type="button" class="btn btn-sm btn-primary-kde"
                                            onclick="ejecutar(${Number(item.id_ind)})">
                                            ${Number(item.avance_induccion || 0) >= 50
                                                ? 'Continuar inducción'
                                                : 'Iniciar inducción'}
                                            <i class="bi bi-arrow-right ms-1"></i>
                                       </button>`
                            }
                        </div>

                    </article>
                </div>
            `;

        });

        $('#listaInducciones').html(html);

    }).fail(function (xhr) {

        console.error(xhr.responseText);
        mostrarMensaje(
            '#mensajeInducciones',
            'danger',
            'No fue posible consultar las inducciones.'
        );

    });

}


/* =========================================================
   INICIAR O CONTINUAR INDUCCIÓN
========================================================= */
function ejecutar(id) {

    induccionActual = iduccion_p.find(function (item) {
        return Number(item.id_ind) === Number(id);
    });

    console.log('Inducción seleccionada:', induccionActual);

    if (!induccionActual || esBloqueada(induccionActual)) return;

    if (esCompletada(induccionActual)) {
        mostrarMensaje(
            '#mensajeInducciones',
            'success',
            'Esta inducción ya está completada.'
        );
        return;
    }

    // id_ind = PK_induccion
    // item_induc = PK_in_per
    console.log('ID real de inducción:', induccionActual.id_ind);
    console.log('ID asignación:', induccionActual.item_induc);

    if (
        Number(induccionActual.avance_induccion || 0) >= 50 ||
        String(induccionActual.etapa || '').toUpperCase() === 'EVALUACIÓN'
    ) {
        cargarEvaluacion();
        return;
    }

    const url = induccionActual.mt || '';

    if (!url) {
        mostrarMensaje(
            '#mensajeInducciones',
            'warning',
            'Esta inducción todavía no tiene una presentación configurada.'
        );
        return;
    }

    $('#tituloPresentacion').text(
        induccionActual.titulo || induccionActual.induc || 'Inducción'
    );

    $('#iframePresentacion').attr('src', url);
    $('#btnFinalizarPresentacion').prop('disabled', false);

    mostrarPantalla('pantallaPresentacion');
}


/* =========================================================
   FINALIZAR PRESENTACIÓN
========================================================= */
function finalizarPresentacion() {

    if (!induccionActual) return;

    // PK_in_per: registro de asignación
    const item_induc = Number(induccionActual.item_induc);

    if (!item_induc) {
        mostrarMensaje(
            '#mensajeInducciones',
            'danger',
            'No se encontró el identificador de la asignación.'
        );
        return;
    }

    Swal.fire({
        title: '¿Ha revisado toda la presentación?',
        icon: 'info',
        showCancelButton: true,
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, continuar'

    }).then(function (result) {

        if (!result.isConfirmed) return;

        const $boton = $('#btnFinalizarPresentacion');

        $boton.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-2"></span>Guardando avance...'
        );

        udpate_status(
            'Evaluación Iniciada',
            50,
            item_induc,
            4,
            1,
            0
        );

    });

}


/* =========================================================
   ACTUALIZAR ESTADO DE INDUCCIÓN
========================================================= */
function udpate_status(
    estado,
    avance,
    item_induc,
    status_i,
    material,
    evaluacion
) {

    $.ajax({
        url: '../web/rutas.php?ruta=update_status_induccion',
        type: 'POST',
        dataType: 'json',
        data: {
            estado: estado,
            avance: avance,
            item_induc: item_induc,
            status_i: status_i,
            material: material,
            evaluacion: evaluacion
        }

    }).done(function (r) {

        console.log('Estado actualizado:', r);

        if (r && r.err) {
            mostrarMensaje(
                '#mensajeEvaluacion',
                'danger',
                r.msg || 'No fue posible guardar el avance.'
            );
            return;
        }

        cargarEvaluacion();

    }).fail(function (xhr) {

        console.error(xhr.responseText);

        mostrarMensaje(
            '#mensajeEvaluacion',
            'danger',
            'Ocurrió un error al guardar el avance.'
        );

    }).always(function () {

        $('#btnFinalizarPresentacion').prop('disabled', false).html(
            'He revisado la presentación <i class="bi bi-arrow-right ms-2"></i>'
        );

    });

}


/* =========================================================
   CARGAR PREGUNTAS
========================================================= */
function cargarEvaluacion() {

    if (!induccionActual) return;

    // Son dos IDs diferentes.
    const item_induc = Number(induccionActual.item_induc);
    const id_induccion = Number(induccionActual.id_ind);

    if (!item_induc || !id_induccion) {
        mostrarMensaje(
            '#mensajeEvaluacion',
            'danger',
            'No se identificó correctamente la inducción asignada.'
        );
        return;
    }

    $('#tituloEvaluacion').text(
        'Evaluación: ' + (induccionActual.titulo || induccionActual.induc || 'Inducción')
    );

    $('#contenedorPreguntas').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary"></div>
            <p class="small text-muted mt-3">Cargando preguntas...</p>
        </div>
    `);

    limpiarMensajes();
    mostrarPantalla('pantallaEvaluacion');

    $.ajax({
        url: API.preguntas,
        type: 'POST',
        dataType: 'json',
        data: {
            item_induc: item_induc,
            id_induccion: id_induccion
        }

    }).done(function (r) {

        console.log('Preguntas:', r);

        if (!r || r.err) {
            $('#contenedorPreguntas').empty();

            mostrarMensaje(
                '#mensajeEvaluacion',
                'warning',
                r?.msg || 'No fue posible cargar las preguntas.'
            );
            return;
        }

        preguntasActuales = Array.isArray(r.preguntas)
            ? r.preguntas
            : [];

        if (!preguntasActuales.length) {

            $('#contenedorPreguntas').html(`
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    No existen preguntas evaluables para esta inducción.
                </div>
            `);

            $('#btnEnviarEvaluacion').prop('disabled', true);
            return;
        }

        $('#btnEnviarEvaluacion').prop('disabled', false);

        renderPreguntas();

    }).fail(function (xhr) {

        console.error(xhr.responseText);

        $('#contenedorPreguntas').empty();

        mostrarMensaje(
            '#mensajeEvaluacion',
            'danger',
            'Error al consultar las preguntas.'
        );

    });

}


/* =========================================================
   DIBUJAR PREGUNTAS Y OPCIONES
========================================================= */
function renderPreguntas() {

    let html = '';

    preguntasActuales.forEach(function (pregunta, index) {

        const multiple = esMultiple(pregunta);

        html += `
            <div class="question-card">

                <div class="d-flex gap-3 align-items-start mb-3">
                    <div class="induction-number">${index + 1}</div>

                    <div class="question-title pt-2">
                        ${escapeHtml(pregunta.pregunta)}
                    </div>
                </div>

                ${pregunta.des_pregunta
                    ? `<div class="text-muted small mb-3">
                            ${escapeHtml(pregunta.des_pregunta)}
                       </div>`
                    : ''
                }

                ${multiple
                    ? `<div class="small text-primary mb-2">
                            <i class="bi bi-check2-square me-1"></i>
                            Puedes seleccionar varias opciones.
                       </div>`
                    : ''
                }
        `;

        (pregunta.opciones || []).forEach(function (opcion) {

            const inputId = `p${Number(pregunta.id)}_o${Number(opcion.id)}`;

            html += `
                <div class="form-check mb-2">

                    <input
                        class="form-check-input"
                        type="${multiple ? 'checkbox' : 'radio'}"
                        name="pregunta_${Number(pregunta.id)}${multiple ? '[]' : ''}"
                        id="${inputId}"
                        value="${Number(opcion.id)}"
                    >

                    <label class="form-check-label" for="${inputId}">
                        ${escapeHtml(opcion.texto)}
                    </label>

                </div>
            `;

        });

        html += '</div>';

    });

    $('#contenedorPreguntas').html(html);

}


/* =========================================================
   GUARDAR EVALUACIÓN
========================================================= */
$('#formEvaluacion').on('submit', function (e) {

    e.preventDefault();

    if (!induccionActual) return;

    const respuestas = [];
    let todasRespondidas = true;

    preguntasActuales.forEach(function (pregunta) {

        const idPregunta = Number(pregunta.id);

        if (esMultiple(pregunta)) {

            const seleccionadas = $(
                `input[name="pregunta_${idPregunta}[]"]:checked`
            ).map(function () {
                return Number(this.value);
            }).get();

            if (!seleccionadas.length) {
                todasRespondidas = false;
            }

            respuestas.push({
                id_pregunta: idPregunta,
                id_opciones: seleccionadas
            });

        } else {

            const seleccionada = $(
                `input[name="pregunta_${idPregunta}"]:checked`
            ).val();

            if (!seleccionada) {
                todasRespondidas = false;
            }

            respuestas.push({
                id_pregunta: idPregunta,
                id_opcion: Number(seleccionada || 0)
            });

        }

    });

    if (!todasRespondidas) {
        mostrarMensaje(
            '#mensajeEvaluacion',
            'warning',
            'Responde todas las preguntas antes de enviar la evaluación.'
        );
        return;
    }

    const $boton = $('#btnEnviarEvaluacion');

    $boton.prop('disabled', true).html(
        '<span class="spinner-border spinner-border-sm me-2"></span>Evaluando respuestas...'
    );

    $.ajax({
        url: API.guardar,
        type: 'POST',
        dataType: 'json',
        data: {
            // PK_in_per
            item_induc: Number(induccionActual.item_induc),

            // PK_induccion
            id_induccion: Number(induccionActual.id_ind),

            respuestas: JSON.stringify(respuestas)
        }

    }).done(function (r) {

        console.log('Resultado evaluación:', r);

        if (!r || r.err) {
            mostrarMensaje(
                '#mensajeEvaluacion',
                'danger',
                r?.msg || 'No fue posible guardar la evaluación.'
            );
            return;
        }

        const nota = Number(r.calificacion || 0).toFixed(2);

        if (r.aprobada === false) {

            Swal.fire({
                icon: 'warning',
                title: 'Evaluación no aprobada',
                html: `
                    <div class="mb-2">Tu calificación fue:</div>
                    <div class="display-5 fw-bold text-danger">${nota}/10</div>
                    <p class="mt-3 mb-0">
                        La nota mínima para aprobar es 8/10.
                        Puedes volver a intentarlo.
                    </p>
                `,
                confirmButtonText: 'Volver a intentar',
                confirmButtonColor: '#3085d6'

            }).then(function () {
                limpiarMensajes();
                cargarEvaluacion();
            });

            return;
        }

        Swal.fire({
            icon: 'success',
            title: '¡Felicitaciones!',
            html: `
                <p>Has aprobado la evaluación.</p>
                <div class="display-5 fw-bold text-success">${nota}/10</div>
                <p class="small text-muted mt-2">
                    Tu inducción ha sido completada correctamente.
                </p>
            `,
            confirmButtonText: 'Continuar',
            confirmButtonColor: '#198754'

        }).then(function () {
            consultarEstado();
        });

    }).fail(function (xhr) {

        console.error(xhr.responseText);

        mostrarMensaje(
            '#mensajeEvaluacion',
            'danger',
            'Ocurrió un error al guardar la evaluación.'
        );

    }).always(function () {

        $boton.prop('disabled', false).html(
            'Enviar evaluación <i class="bi bi-check-circle ms-2"></i>'
        );

    });

});


/* =========================================================
   REFRESCAR ESTADOS DESDE EL SERVIDOR
========================================================= */
function consultarEstado() {

    if (!colaborador || !colaborador.ci) return;

    $.ajax({
        url: API.consultar,
        type: 'POST',
        dataType: 'json',
        data: {
            ci: colaborador.ci
        }

    }).done(function (r) {

        if (r && !r.err) {

            colaborador = r.colaborador || colaborador;

            inducciones = Array.isArray(r.inducciones)
                ? r.inducciones
                : [];

            limpiarMensajes();
            buscar_inducciones_ss();
            mostrarPantalla('pantallaInducciones');

        }

    }).fail(function (xhr) {

        console.error(xhr.responseText);

        mostrarMensaje(
            '#mensajeEvaluacion',
            'warning',
            'La evaluación se guardó, pero no se pudo actualizar el panel. Vuelve a consultar tus inducciones.'
        );

    });

}


/* =========================================================
   NAVEGACIÓN Y SALIDA
========================================================= */
function volverInducciones() {

    $('#iframePresentacion').attr('src', 'about:blank');

    limpiarMensajes();
    mostrarPantalla('pantallaInducciones');

}

function salir() {

    colaborador = null;
    inducciones = [];
    induccionActual = null;
    preguntasActuales = [];
    iduccion_p = [];

    $('#ci').val('');
    $('#navNombre').text('');
    $('#userNavbar').addClass('hidden');
    $('#listaInducciones').empty();
    $('#contenedorPreguntas').empty();
    $('#iframePresentacion').attr('src', 'about:blank');

    $('#btnEnviarEvaluacion').prop('disabled', false);

    limpiarMensajes();
    mostrarPantalla('pantallaLogin');

}
