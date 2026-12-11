
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal de Inducciones | Kluane Drilling Ecuador</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" href="https://kluane.itdospuntocero.net/PTH/IMG/kdeValores.png">
    <link href="../css/inducciones.css" rel="stylesheet">
</head>

<body>

<!-- =====================================================
     NAVBAR
====================================================== -->

<nav class="navbar-kde">
    <div class="container d-flex justify-content-between align-items-center">

        <div class="kde-brand">

            <div class="kde-logo">
                <img src="../img/logo.png"
                     alt="Kluane Drilling"
                     onerror="this.remove(); this.nextElementSibling.classList.remove('d-none');">

                <i class="bi bi-building d-none"></i>
            </div>

            <div>
                <div class="kde-company">KLUANE DRILLING ECUADOR</div>
                <div class="kde-subtitle"> Bienvenido al programa de formación y capacitación</div>
            </div>

        </div>

        <div id="userNavbar" class="kde-user hidden">

            <i class="bi bi-person-circle me-2"></i>

            <span id="navNombre"></span>

            <button type="button"
                    class="btn btn-sm btn-outline-light ms-3"
                    onclick="salir()">

                <i class="bi bi-box-arrow-right me-1"></i>
                Salir

            </button>

        </div>

    </div>
</nav>


<main class="main-container">

    <!-- =================================================
         1. IDENTIFICACIÓN
    ================================================== -->

    <section id="pantallaLogin">

        <div class="login-wrapper">

            <div class="card-main login-card">

                <div class="text-center mb-4">

                    <img src="../img/kde_info.png"
                         alt="Kluane Drilling Ecuador"
                         class="login-logo mb-3"
                         onerror="this.style.display='none';">

                  

                    <h1 class="section-title mb-2">
                        Portal de Inducciones
                    </h1>

             

                </div>

                <hr class="my-4">

                <form id="formCI" autocomplete="off">

                    <!-- CÉDULA -->

                                    
                    <div class="mb-3 mt-4">

                        <label for="ci" class="login-label mb-2">
                            Número de identificación
                        </label>

                        <input type="text"
                            class="form-control"
                            id="ci"
                            name="ci"
                            maxlength="10"
                            inputmode="numeric"
                            placeholder="Ingrese su número de cédula"
                            required>

                        <div class="d-flex align-items-center gap-2 mt-2">

                            <i class="bi bi-info-circle text-secondary"
                            style="font-size:11px;"></i>

                            <small style="font-size:11px; color:#9AA3AF;">
                                Utilice la cédula registrada en la empresa.
                            </small>

                        </div>

                    </div>


                    <!-- TRATAMIENTO DE DATOS -->

                    <div class="privacy-box mb-3">

                        <div class="d-flex align-items-center gap-2 mb-3">

                            <i class="bi bi-shield-lock"
                               style="font-size:20px;color:#17365D;"></i>

                            <span class="privacy-title">
                                Protección de datos personales
                            </span>

                        </div>

                        <p class="privacy-description mb-3">

                            Kluane Drilling Ecuador S.A. utilizará los datos
                            personales proporcionados para gestionar la
                            identificación del colaborador, consultar las
                            inducciones asignadas, registrar su participación,
                            evaluar sus conocimientos y mantener el seguimiento
                            de su proceso de capacitación, conforme a la
                            normativa vigente de protección de datos personales.

                        </p>

                        <div class="form-check privacy-check mb-3">

                            <input class="form-check-input"
                                   type="checkbox"
                                   id="aceptoDatos"
                                   name="aceptoDatos"
                                   required>

                            <label class="form-check-label"
                                   for="aceptoDatos">

                                Declaro que he leído la información y acepto
                                el tratamiento de mis datos personales para
                                las finalidades indicadas.

                            </label>

                        </div>

                        <div class="border-top pt-2">

                            <a href="../documentos/politica_privacidad.pdf"
                               target="_blank"
                               rel="noopener"
                               class="privacy-link">

                                <i class="bi bi-file-earmark-pdf me-1"></i>
                                Consultar política de privacidad

                            </a>

                        </div>

                    </div>

                    <!-- CONSULTAR -->

                    <button type="submit"
                            class="btn btn-primary-kde w-100"
                            id="btnConsultar">

                        Consultar mis inducciones
                        <i class="bi bi-arrow-right ms-2"></i>

                    </button>

                </form>

                <div id="mensajeLogin"
                     class="mt-3"
                     aria-live="polite"></div>

                <div class="mt-4 pt-3 border-top text-center">

                    <div class="small text-muted">
                        <i class="bi bi-shield-check me-1"></i>
                        Acceso seguro y confidencial
                    </div>

                    <div class="small text-muted mt-2">
                        KLUANE DRILLING ECUADOR S.A.
                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =================================================
         2. PANEL DE INDUCCIONES
    ================================================== -->

    <section id="pantallaInducciones" class="hidden">

        <div class="content-header mb-4">

            <div>

                <div class="eyebrow mb-2">
                    ÁREA DE CAPACITACIÓN
                </div>

                <h1 class="section-title mb-2">
                    Mis inducciones
                </h1>

                <p class="section-subtitle mb-0">
                    Completa cada capacitación siguiendo el orden establecido.
                </p>

            </div>

            <span class="badge text-bg-light border text-secondary px-3 py-2">

                <i class="bi bi-shield-check me-1"></i>
                Formación corporativa

            </span>

        </div>


        <!-- RESUMEN DEL COLABORADOR -->

        <div class="card-main summary-card mb-4">

            <div class="row align-items-center g-3">

                <div class="col-md-8">

                    <div class="d-flex align-items-center gap-3">

                        <div class="summary-icon">
                            <i class="bi bi-person-badge"></i>
                        </div>

                        <div>

                            <div class="mini-label mb-1">
                                COLABORADOR
                            </div>

                            <h5 class="fw-bold mb-1" id="nombreColaborador">
                                Colaborador
                            </h5>


                        </div>

                    </div>

                </div>

                <div class="col-md-4 text-md-end">

                    <div class="mini-label">
                        PROGRESO GENERAL
                    </div>

                    <div class="summary-value" id="porcentajeGeneral">
                        0%
                    </div>

                </div>

            </div>

            <div class="progress mt-3">

                <div class="progress-bar"
                     id="barraGeneral"
                     style="width:0%">
                </div>

            </div>

            <div class="d-flex justify-content-between mt-2">

                <span class="mini-label" id="textoCompletadas">
                    0 de 0 inducciones completadas
                </span>

                <span class="mini-label">
                    Avance de capacitación
                </span>

            </div>

        </div>


        <!-- LISTADO -->

        <div class="d-flex align-items-center justify-content-between mb-3">

            <h5 class="fw-bold mb-0" style="color:var(--kde-dark)">
                Ruta de aprendizaje
            </h5>

            <span class="small text-muted">
                <i class="bi bi-lock me-1"></i>
                Desbloqueo secuencial
            </span>

        </div>

        <div class="row g-3" id="listaInducciones"></div>

        <div id="mensajeInducciones" class="mt-3"></div>

    </section>


    <!-- =================================================
         3. PRESENTACIÓN
    ================================================== -->

    <section id="pantallaPresentacion" class="hidden">

        <div class="content-header mb-3">

            <div>

                <button type="button"
                        class="btn btn-sm btn-outline-secondary mb-3"
                        onclick="volverInducciones()">

                    <i class="bi bi-arrow-left me-1"></i>
                    Mis inducciones

                </button>

                <div class="eyebrow mb-1">
                    MATERIAL DE CAPACITACIÓN
                </div>

                <h2 class="section-title mb-1" id="tituloPresentacion">
                    Inducción
                </h2>

                <p class="section-subtitle mb-0">
                    Revisa el material antes de continuar a la evaluación.
                </p>

            </div>

            <span class="badge text-bg-light border text-secondary px-3 py-2">

                <i class="bi bi-easel2 me-1"></i>
                Presentación

            </span>

        </div>


        <div class="card-main p-3 p-md-4">

            <iframe id="iframePresentacion"
                    class="presentation-frame"
                    title="Presentación de inducción"
                    allowfullscreen>
            </iframe>

            <div class="presentation-note mt-3">

                <i class="bi bi-info-circle me-1"></i>

                Revisa el contenido completo. Al terminar, selecciona
                «He revisado la presentación» para continuar.
                La confirmación se registra en el sistema.

            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-3">

                <span class="small text-muted">

                    <i class="bi bi-cloud-check me-1"></i>
                    El avance se registra en tu proceso de inducción.

                </span>

                <button type="button"
                        class="btn btn-primary-kde"
                        id="btnFinalizarPresentacion"
                        onclick="finalizarPresentacion()">

                    He revisado la presentación
                    <i class="bi bi-arrow-right ms-2"></i>

                </button>

            </div>

        </div>

    </section>


    <!-- =================================================
         4. EVALUACIÓN
    ================================================== -->

    <section id="pantallaEvaluacion" class="hidden">

        <div class="content-header mb-4">

            <div>

                <button type="button"
                        class="btn btn-sm btn-outline-secondary mb-3"
                        onclick="volverInducciones()">

                    <i class="bi bi-arrow-left me-1"></i>
                    Mis inducciones

                </button>

                <div class="eyebrow mb-1">
                    VALIDACIÓN DE CONOCIMIENTOS
                </div>

                <h2 class="section-title mb-1" id="tituloEvaluacion">
                    Evaluación de conocimientos
                </h2>

                <p class="section-subtitle mb-0">
                    Responde las preguntas. Podrás guardar tus respuestas
                    y continuar después.
                </p>

            </div>

            <span class="badge text-bg-light border text-secondary px-3 py-2">

                <i class="bi bi-clipboard-check me-1"></i>
                Evaluación

            </span>

        </div>


        <div class="card-main p-3 p-md-4">

            <form id="formEvaluacion">

                <div id="contenedorPreguntas"></div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">

                    <span class="small text-muted">

                        <i class="bi bi-save me-1"></i>
                        Tus respuestas se envían al servidor al guardar.

                    </span>

                    <button type="submit"
                            class="btn btn-primary-kde"
                            id="btnEnviarEvaluacion">

                        Enviar evaluación
                        <i class="bi bi-check-circle ms-2"></i>

                    </button>

                </div>

            </form>

            <div id="mensajeEvaluacion" class="mt-3"></div>

        </div>

    </section>


    <!-- FOOTER -->

    <div class="footer-note">
        KLUANE DRILLING ECUADOR S.A. · PORTAL DE INDUCCIONES
    </div>

</main>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.js" integrity="sha512-+k1pnlgt4F1H8L7t3z95o3/KO+o78INEcXTbnoJQ/F2VqDVhWoaiVml/OEHv9HsVgxUaVW+IbiZPUJQfF/YxZw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/inducciones.fn.js"></script>

</body>
</html>
