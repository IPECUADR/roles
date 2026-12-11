
/* =========================================================
   CONFIGURACIÓN
   Ajusta las rutas para que coincidan con tus controladores.
========================================================= */
const API = {
    consultar: '../web/rutas.php?ruta=consultar',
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
    return String(item.estado || 'PENDIENTE').toUpperCase();
}

function esCompletada(item) {
    return ['COMPLETADA', 'APROBADA', 'FINALIZADA'].includes(estadoNormalizado(item));
}

function esBloqueada(item) {
    return estadoNormalizado(item) === 'BLOQUEADA';
}

/* =========================================================
   IDENTIFICACIÓN Y CONSULTA
   Respuesta esperada:
   {
     err:false,
     colaborador:{ci,nombre,cargo},
     inducciones:[{
       id,titulo,descripcion,presentacion_url,
       estado,etapa,progreso
     }]
   }
========================================================= */
$('#formCI').on('submit', function (e) {
    e.preventDefault();
    limpiarMensajes();

    const ci = $('#ci').val().trim();

    if (!/^\d{10}$/.test(ci)) {
        mostrarMensaje('#mensajeLogin', 'warning', 'Ingresa una cédula de 10 dígitos.');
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
        if (!r || r.err) {
            mostrarMensaje('#mensajeLogin', 'warning', r?.msg || 'No se encontraron inducciones asignadas.');
            return;
        }


        console.log('Respuesta del servidor:', r);
      

    
        $('#navNombre').text(r.nm || 'Colaborador');
        $('#userNavbar').removeClass('hidden');
        $('#nombreColaborador').text(r.nm || 'Colaborador');
       
    
        buscar_inducciones_ss();
        mostrarPantalla('pantallaInducciones');
    }).fail(function (xhr) {
        console.error(xhr.responseText);
        mostrarMensaje('#mensajeLogin', 'danger', 'No fue posible consultar las inducciones. Intenta nuevamente.');
    }).always(function () {
        $boton.prop('disabled', false).html(
            'Consultar mis inducciones <i class="bi bi-arrow-right ms-2"></i>'
        );
    });
});

/* =========================================================
   PANEL Y DESBLOQUEO VISUAL
   El servidor debe enviar el estado real de cada asignación.
========================================================= */

let iduccion_p = [];

function buscar_inducciones_ss() {

    $.post('../web/rutas.php?ruta=inducciones_asignadas', function (r) {

          console.log(r);

          iduccion_p = r; 

        $('#listaInducciones').empty();

        if (r.err) {
            mensaje(r.icon, r.msg);
            return;
        }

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

        r.forEach((item, index) => {

                    let color = '';

                    switch (parseInt(item.id_est_in)) {
                        case 1:
                            color = 'success'; // Verde
                            break;

                        case 2:
                            color = 'warning'; // Gris
                            break;

                        case 3:
                            color = 'primary'; // Azul
                            break;

                        case 4:
                            color = 'info'; // Celeste
                            break;

                        default:
                            color = 'dark';
                            break;
                    }


            const bloqueada = index !== 0;

            html += `
                <div class="col-md-6 col-lg-4">

                    <article class="induction-card ${bloqueada ? 'induction-locked' : ''}">

                        <div class="d-flex justify-content-between align-items-start mb-3">

                            <div class="induction-number">
                                ${index + 1}
                            </div>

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
                                : `<button type="button" class="btn btn-sm btn-primary-kde"
                                        onclick="ejecutar(${Number(item.id_ind)})">
                                        Iniciar inducción
                                        <i class="bi bi-arrow-right ms-1"></i>
                                   </button>`
                            }

                        </div>

                    </article>

                </div>
            `;

        });

        $('#listaInducciones').html(html);

    }, 'json').fail(function () {

        mensaje('error', 'No fue posible consultar las inducciones.');

    });

}

/* =========================================================
   INICIAR O CONTINUAR
========================================================= */
function ejecutar(id) {
    induccionActual = iduccion_p.find(item => Number(item.id_ind) === Number(id));

    console.log(induccionActual); 

    if (!induccionActual || esBloqueada(induccionActual)) return;

    if (esCompletada(induccionActual)) {
        mostrarMensaje('#mensajeInducciones', 'success', 'Esta inducción ya está completada.');
        return;
    }

  
    const url = induccionActual.mt || '';
    if (!url) {
        mostrarMensaje('#mensajeInducciones', 'warning', 'Esta inducción todavía no tiene una presentación configurada.');
        return;
    }

    $('#tituloPresentacion').text(induccionActual.titulo || 'Inducción');
    $('#iframePresentacion').attr('src', url);
    $('#btnFinalizarPresentacion').prop('disabled', false);
    mostrarPantalla('pantallaPresentacion');
}

/* =========================================================
   CONFIRMAR PRESENTACIÓN
   IMPORTANTE:
   Google Slides embebido no permite comprobar desde JS si la
   persona recorrió cada diapositiva. Este botón registra una
   confirmación del usuario. Para validación real, usar visor
   propio con páginas controladas o un LMS que reporte eventos.
========================================================= */
function finalizarPresentacion() {
    if (!induccionActual) return;

           console.log(induccionActual);


           item_induc = induccionActual.item_induc

            Swal.fire({
            title: "¿Ha revisado toda la presentacion ?",

            icon: "info",
            showCancelButton: true,
            cancelButtonText:"Cancelar",
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si, continuar"
            }).then((result) => {
            if (result.isConfirmed){

                const $boton = $('#btnFinalizarPresentacion');
                $boton.prop('disabled', true).text('Guardando avance...');

                estado ='Evaluación Iniciada';
                avance = 50;
                status_i = 4;
                material = 1; 
                evaluacion = 0;  
              


                
            udpate_status(estado, avance, item_induc, status_i, material, evaluacion);

  }
    
    

});




   




  
    
}



function udpate_status(estado, avance, item_induc, status_i, material, evaluacion){



 $.post('../web/rutas.php?ruta=update_status_induccion', {estado, avance, item_induc, status_i, material, evaluacion}, function (r) {

     console.log(r);

   
}, 'json')

.fail(function (xhr) {

    console.error(xhr.responseText);
    alert('Ocurrió un error al guardar el avance.');

})

.always(function () {
          
     const $boton = $('#btnFinalizarPresentacion');

      $boton.prop('disabled', false).html(
            'He revisado la presentación <i class="bi bi-arrow-right ms-2"></i>'
        );

});











}


function cargar_preguntas(){




 $.post('../web/rutas.php?ruta=preguntas_induccion', function (r) {

     console.log(r);

   
}, 'json')



}

/* =========================================================
   CARGAR PREGUNTAS Y RESPUESTAS EXISTENTES
   Respuesta preguntas esperada:
   {err:false,preguntas:[{id,pregunta,opciones:[{id,texto}]}]}
   Respuesta respuestas esperada:
   {err:false,respuestas:[{id_pregunta,id_opcion}]}
========================================================= */
function cargarEvaluacion() {
    if (!induccionActual) return;

    $('#tituloEvaluacion').text('Evaluación: ' + (induccionActual.titulo || 'Inducción'));
    $('#contenedorPreguntas').html(
        '<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="small text-muted mt-3">Cargando evaluación...</p></div>'
    );
    mostrarPantalla('pantallaEvaluacion');

    $.ajax({
        url: API.preguntas,
        type: 'POST',
        dataType: 'json',
        data: { id_induccion: induccionActual.id }
    }).done(function (r) {
        if (!r || r.err) {
            $('#contenedorPreguntas').html('');
            mostrarMensaje('#mensajeEvaluacion', 'warning', r?.msg || 'No fue posible cargar las preguntas.');
            return;
        }

        preguntasActuales = Array.isArray(r.preguntas) ? r.preguntas : [];
        if (!preguntasActuales.length) {
            $('#contenedorPreguntas').html('<div class="alert alert-info">Esta inducción todavía no tiene preguntas configuradas.</div>');
            return;
        }

        renderPreguntas();
        cargarRespuestasGuardadas();
    }).fail(function (xhr) {
        console.error(xhr.responseText);
        $('#contenedorPreguntas').html('');
        mostrarMensaje('#mensajeEvaluacion', 'danger', 'Error al consultar las preguntas.');
    });
}

function renderPreguntas() {
    let html = '';

    preguntasActuales.forEach(function (pregunta, index) {
        html += `
            <div class="question-card">
                <div class="d-flex gap-3 align-items-start mb-3">
                    <div class="induction-number">${index + 1}</div>
                    <div class="question-title pt-2">${escapeHtml(pregunta.pregunta)}</div>
                </div>`;

        (pregunta.opciones || []).forEach(function (opcion) {
            const inputId = `p${Number(pregunta.id)}_o${Number(opcion.id)}`;
            html += `
                <div class="form-check">
                    <input class="form-check-input" type="radio"
                           name="pregunta_${Number(pregunta.id)}"
                           id="${inputId}" value="${Number(opcion.id)}">
                    <label class="form-check-label" for="${inputId}">
                        ${escapeHtml(opcion.texto)}
                    </label>
                </div>`;
        });

        html += '</div>';
    });

    $('#contenedorPreguntas').html(html);
}

function cargarRespuestasGuardadas() {
    $.ajax({
        url: API.respuestas,
        type: 'POST',
        dataType: 'json',
        data: { id_induccion: induccionActual.id }
    }).done(function (r) {
        if (!r || r.err || !Array.isArray(r.respuestas)) return;

        r.respuestas.forEach(function (respuesta) {
            const preguntaId = Number(respuesta.id_pregunta);
            const opcionId = Number(respuesta.id_opcion);
            $(`input[name="pregunta_${preguntaId}"][value="${opcionId}"]`).prop('checked', true);
        });
    }).fail(function (xhr) {
        console.warn('No se pudieron recuperar las respuestas guardadas.', xhr.responseText);
    });
}

/* =========================================================
   GUARDAR EVALUACIÓN
   Se envían solo respuestas seleccionadas.
   El backend debe validar preguntas, opciones y aprobación.
========================================================= */
$('#formEvaluacion').on('submit', function (e) {
    e.preventDefault();
    if (!induccionActual) return;

    const respuestas = [];
    preguntasActuales.forEach(function (pregunta) {
        const seleccionada = $(`input[name="pregunta_${Number(pregunta.id)}"]:checked`).val();
        if (seleccionada) {
            respuestas.push({
                id_pregunta: Number(pregunta.id),
                id_opcion: Number(seleccionada)
            });
        }
    });

    if (respuestas.length !== preguntasActuales.length) {
        mostrarMensaje('#mensajeEvaluacion', 'warning', 'Responde todas las preguntas antes de enviar la evaluación.');
        return;
    }

    const $boton = $('#btnEnviarEvaluacion');
    $boton.prop('disabled', true).html(
        '<span class="spinner-border spinner-border-sm me-2"></span>Enviando...'
    );

    $.ajax({
        url: API.guardar,
        type: 'POST',
        dataType: 'json',
        data: {
            id_induccion: induccionActual.id,
            respuestas: JSON.stringify(respuestas)
        }
    }).done(function (r) {
        if (!r || r.err) {
            mostrarMensaje('#mensajeEvaluacion', 'danger', r?.msg || 'No fue posible guardar la evaluación.');
            return;
        }

        if (r.aprobada === false) {
            mostrarMensaje('#mensajeEvaluacion', 'warning', r.msg || 'La evaluación no fue aprobada. Puedes revisar el material e intentarlo nuevamente.');
            return;
        }

        mostrarMensaje('#mensajeEvaluacion', 'success', r.msg || '¡Felicitaciones! Has completado esta inducción.');
        setTimeout(consultarEstado, 1200);
    }).fail(function (xhr) {
        console.error(xhr.responseText);
        mostrarMensaje('#mensajeEvaluacion', 'danger', 'Ocurrió un error al guardar la evaluación.');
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
        data: { ci: colaborador.ci }
    }).done(function (r) {
        if (r && !r.err) {
            colaborador = r.colaborador || colaborador;
            inducciones = Array.isArray(r.inducciones) ? r.inducciones : [];
            renderInducciones();
            limpiarMensajes();
            mostrarPantalla('pantallaInducciones');
        }
    }).fail(function (xhr) {
        console.error(xhr.responseText);
        mostrarMensaje('#mensajeEvaluacion', 'warning', 'La evaluación se guardó, pero no se pudo actualizar el panel. Vuelve a consultar tus inducciones.');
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

    $('#ci').val('');
    $('#navNombre').text('');
    $('#userNavbar').addClass('hidden');
    $('#listaInducciones').empty();
    $('#iframePresentacion').attr('src', 'about:blank');
    limpiarMensajes();
    mostrarPantalla('pantallaLogin');
}