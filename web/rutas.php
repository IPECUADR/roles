<?php

/// Restricción de acceso desde navegador

// Obtener ruta
$ruta = $_GET['ruta'] ?? 'home';

// Definir rutas
$rutas = [

    // ==========================================
    // CONTROLADORES
    // ==========================================

    'dashboard' => '../controller/dashboard.php',
    'logout' => '../controller/log_out.php',
    'roles' => '../controller/rol.php',
    'home' => '../controller/home.php',
    'vacaciones' => '../controller/vacaciones.php',
    'perfil' => '../controller/perfil.php',
    'configuracion' => '../controller/configuracion.php',
    'recuperar' => '../controller/recuperar-clave.php',
    'Valoración/Ejecución' => '../controller/ejecucion.php',

    // ==========================================
    // RECUPERACIÓN Y AUTENTICACIÓN
    // ==========================================

    'verificar' => '../db/recuperar.php',
    'mail' => '../mail/mail.php',
    'validate' => '../views/kluane.info.php',
    'token_validate' => '../db/validate_change.php',
    'cambio' => '../db/up_pas_rcp.php',

    // ==========================================
    // CONSULTAS GENERALES
    // ==========================================

    'total_personas' => '../db/ct_personas.php',
    'total_roles' => '../db/ct_roles.ad.php',
    'total_aceptaciones' => '../db/ct_aceptaciones.php',
    'contar_roles' => '../db/ct_roles.php',
    'procesos' => '../db/cg_procesos.php',

    // ==========================================
    // VALORACIÓN DEL DESEMPEÑO
    // ==========================================

    'evaluaciones' => '../db/cg_evaluaciones_asignadas.php',

    'evaluador_pendientes' => '../db/cg_evaluados_evaluador_pendiente.php',
    'evaluador' => '../db/cg_evaluados_evaluador.php',

    // ==========================================
    // REPORTES
    // ==========================================

    'reporte_ejecucion_evaluador' => '../db/cg_reporte_evaluador_ejecucion.php',

    // ==========================================
    // EJECUCIÓN DE VALORACIÓN
    // ==========================================

    'evaluador_ejecutados' => '../db/cg_evaluados_evaluador_ejecutados.php',
    'evaluaciones_ejecucion' => '../db/cg_tipos_ev_admin.php',
    'cargar_ejecucion' => '../db/cg_listado_ejecucion.php',
    'ejecucion_evaluadores' => '../db/cg_listado_ejecucio_evaluadores.php',

    // ==========================================
    // ELEMENTOS DE VALORACIÓN
    // ==========================================

    'elemntos_valoracion' => '../db/cg_elentos_valoracion.php',
    'preguntas_evaluador' => '../db/cg_preguntas_evaluador.php',
    'up_item_evaluacion_des' => '../db/up_item_val_des.php',

    // ==========================================
    // AUTOEVALUACIÓN
    // ==========================================

    'aut_ev_elementos' => '../db/cg_elementos_auto_evaluacion.php',
    'aut_ev_elements_ejecutados' => '../db/cg_elementos_auto_evaluacion_ejecutados.php',
    'aut_cg_preguntas' => '../db/cg_preguntas_aut_evaluacio.php',

    // ==========================================
    // VACACIONES
    // ==========================================

    'mostar_vacaciones_periodo' => '../db/cg_vaciones_clbr.php',
    'mostar_vacaciones_proceso' => '../db/cg_vaciones_proceso.php',
    'seleccion' => '../db/cg_vaciones_clbr_selct.php',

    // ==========================================
    // OTROS CONTROLADORES
    // ==========================================

    'Reglamneto' => '../controller/reglamento.php',
    'Canales' => '../controller/canales.php',
    'KD' => '../controller/kd_tescucha.php',
    'areas' => '/../../KDE/DATABASE/cargar_areas.php',

    // ==========================================
    // POSTULACIONES
    // ==========================================

    'postulacion' => '../controller/postulacion.php',
    'evaluar' => '../controller/valoracion.php',
    'mensaje' => '../controller/msg.postulacion.php',
    'postulaciones' => '../controller/postulaciones.php',
    'mostar_postulaciones' => '../db/cg_postulaciones.php',

    // ==========================================
    // POLÍTICAS
    // ==========================================

    'Politicas/Kluane' => '../controller/politicas.php',
    'cargar_politicas' => '../db/cg_politicas_kde.php',

    // ==========================================
    // RESULTADOS DE VALORACIÓN
    // ==========================================

    'resultados' => '../db/cg_resultados_valoracion.php',
    'kpi_individual' => '../db/kpi_resultados_individuales.php',
    'hse_individual' => '../db/hse_resultados_individuales.php',
    'competencias_individual' => '../db/competencias_resultados_individuales.php',

    'resultados_jefe' => '../db/cg_resultados_valoracion_jefatura.php',
    'hse_individual_jefe' => '../db/hse_resultados_individuales_jefe.php',
    'kpi_individual_jefe' => '../db/kpi_resultados_individuales_jefe.php',
    'competencias_individual_jefe' => '../db/competencias_resultados_individuales_jefe.php',

    'reporte_Admin' => '../db/cg_resultados_valoracion_report.php',
    'reporte_Admin_90' => '../db/cg_resultados_valoracion_report_90.php',

    // ==========================================
    // RESULTADOS POR ID DE USUARIO
    // ==========================================

    'cg_resultados_valoracion_id' => '../db/cg_resultados_valoracion_id.php',
    'kpi_resultados_individuales_id' => '../db/kpi_resultados_individuales_id.php',
    'hse_resultados_individuales_id' => '../db/hse_resultados_individuales_id.php',
    'competencias_resultados_individuales_id' => '../db/competencias_resultados_individuales_id.php',

    // ==========================================
    // MÓDULO DE INDUCCIONES
    // ==========================================

    // Controlador
    'inducciones' => '../controller/inducciones.php',

    // Consultas
    'consultar' => '../db/cg_registro_induccion.php',
    'inducciones_asignadas' => '../db/cg_inducciones_asignadas.php',

    // Actualización de progreso y estado
    'update_status_induccion' => '../db/up_status_induccion.php',

    // Evaluación: carga de preguntas y opciones
    'preguntas_induccion' => '../db/cg_preguntas_induccion.php',
    'cargar_preguntas_induccion' => '../db/cg_preguntas_induccion.php',

    // Evaluación: guardar respuestas
    'guardar_respuestas_induccion' => '../db/guardar_respuestas_induccion.php'

];

// ==========================================
// VALIDAR Y EJECUTAR RUTA
// ==========================================

if (array_key_exists($ruta, $rutas)) {

    require $rutas[$ruta];

} else {

    http_response_code(404);
    require '../views/404.php';

}
