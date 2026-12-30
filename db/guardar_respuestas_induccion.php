
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'err' => true,
        'msg' => 'Método no permitido'
    ]);

    exit;
}

require_once '../sys/sys.induc.php';

$ci = $_SESSION['id'] ?? null;

// PK_in_per
$item_induc = (int) ($_POST['item_induc'] ?? 0);

// PK_induccion
$id_induccion = (int) ($_POST['id_induccion'] ?? 0);

$respuestas = json_decode($_POST['respuestas'] ?? '[]', true);

if (
    !$ci ||
    !$item_induc ||
    !$id_induccion ||
    !is_array($respuestas) ||
    empty($respuestas)
) {
    echo json_encode([
        'err' => true,
        'msg' => 'Datos incompletos o inválidos.'
    ]);
    exit;
}

// Configuración de evaluación.
$RESPUESTA_CORRECTA = 1;
$NOTA_APROBACION = 8;

// Estado de inducción.
$ESTADO_TERMINADO = 1;

try {

    $pdo->beginTransaction();

    /* =====================================================
       1. IDENTIFICAR AL COLABORADOR
    ===================================================== */

    $stmtPersona = $pdo->prepare("
        SELECT PK_persona
        FROM persona
        WHERE ci_p = :ci
        LIMIT 1
    ");

    $stmtPersona->execute([
        ':ci' => $ci
    ]);

    $idPersona = (int) $stmtPersona->fetchColumn();

    if (!$idPersona) {
        throw new Exception('No se encontró al colaborador.');
    }


    /* =====================================================
       2. VALIDAR REGISTRO DE ASIGNACIÓN
    ===================================================== */

    $stmtAsignacion = $pdo->prepare("
        SELECT
            PK_in_per,
            FK_persona,
            FK_induccion
        FROM induccion_persona
        WHERE
            PK_in_per = :asignacion
            AND FK_persona = :persona
            AND FK_induccion = :induccion
        LIMIT 1
        FOR UPDATE
    ");

    $stmtAsignacion->execute([
        ':asignacion' => $item_induc,
        ':persona' => $idPersona,
        ':induccion' => $id_induccion
    ]);

    $asignacion = $stmtAsignacion->fetch(PDO::FETCH_ASSOC);

    if (!$asignacion) {
        throw new Exception('La asignación no corresponde a esta inducción.');
    }


    /* =====================================================
       3. CONSULTAR OPCIONES DE LA EVALUACIÓN
    ===================================================== */

    $stmtPreguntas = $pdo->prepare("
        SELECT
            q.PK_quest,
            q.FK_pregunta,
            q.FK_v_vr,
            q.peso_quest

        FROM questionario q

        WHERE
            q.FK_induccion = :induccion
            AND q.status_quest = 1

        ORDER BY
            q.FK_pregunta,
            q.PK_quest
    ");

    $stmtPreguntas->execute([
        ':induccion' => $id_induccion
    ]);

    $opcionesBD = $stmtPreguntas->fetchAll(PDO::FETCH_ASSOC);

    $preguntasBD = [];

    foreach ($opcionesBD as $opcion) {

        $idPregunta = (int) $opcion['FK_pregunta'];
        $idOpcion = (int) $opcion['PK_quest'];

        if (!isset($preguntasBD[$idPregunta])) {
            $preguntasBD[$idPregunta] = [
                'opciones' => [],
                'correctas' => [],
                'peso' => 0
            ];
        }

        $preguntasBD[$idPregunta]['opciones'][] = $idOpcion;

        if ((int) $opcion['FK_v_vr'] === $RESPUESTA_CORRECTA) {

            $preguntasBD[$idPregunta]['correctas'][] = $idOpcion;

            $preguntasBD[$idPregunta]['peso'] +=
                (float) $opcion['peso_quest'];

        }

    }

    // Eliminar preguntas que no tengan respuestas correctas
    // o que no tengan peso de evaluación.
    foreach ($preguntasBD as $idPregunta => $datos) {

        if (
            empty($datos['correctas']) ||
            $datos['peso'] <= 0
        ) {
            unset($preguntasBD[$idPregunta]);
        }

    }

    if (empty($preguntasBD)) {
        throw new Exception('Esta inducción no tiene preguntas correctamente configuradas.');
    }


    /* =====================================================
       4. VALIDAR RESPUESTAS RECIBIDAS
    ===================================================== */

    $respuestasProcesadas = [];
    $pesoTotal = 0;
    $pesoObtenido = 0;

    foreach ($preguntasBD as $idPregunta => $datos) {
        $pesoTotal += $datos['peso'];
    }

    foreach ($respuestas as $respuesta) {

        $idPregunta = (int) ($respuesta['id_pregunta'] ?? 0);

        if (!$idPregunta || !isset($preguntasBD[$idPregunta])) {
            throw new Exception(
                'La pregunta ' . $idPregunta . ' no pertenece a esta evaluación.'
            );
        }

        if (isset($respuestasProcesadas[$idPregunta])) {
            throw new Exception('Se recibió una pregunta duplicada.');
        }

        $datosPregunta = $preguntasBD[$idPregunta];

        // Admite selección simple y múltiple.
        if (isset($respuesta['id_opciones'])) {

            if (!is_array($respuesta['id_opciones'])) {
                throw new Exception('Formato de respuesta múltiple inválido.');
            }

            $seleccionadas = array_map(
                'intval',
                $respuesta['id_opciones']
            );

        } else {

            $seleccionadas = [
                (int) ($respuesta['id_opcion'] ?? 0)
            ];

        }

        $seleccionadas = array_values(
            array_unique(
                array_filter($seleccionadas, function ($valor) {
                    return $valor > 0;
                })
            )
        );

        if (empty($seleccionadas)) {
            throw new Exception('Debes responder todas las preguntas.');
        }

        // Comprobar que cada opción pertenezca a la pregunta.
        foreach ($seleccionadas as $idOpcion) {

            if (!in_array($idOpcion, $datosPregunta['opciones'], true)) {
                throw new Exception(
                    'Una opción seleccionada no pertenece a la pregunta.'
                );
            }

        }

        $correctas = $datosPregunta['correctas'];

        sort($seleccionadas);
        sort($correctas);

        // Para selección múltiple deben coincidir todas
        // las opciones correctas y no puede existir ninguna incorrecta.
        $esCorrecta = ($seleccionadas === $correctas);

        if ($esCorrecta) {
            $pesoObtenido += $datosPregunta['peso'];
        }

        $respuestasProcesadas[$idPregunta] = $seleccionadas;

    }

    // Verificar que se hayan contestado todas las preguntas.
    if (count($respuestasProcesadas) !== count($preguntasBD)) {
        throw new Exception('Debes responder todas las preguntas de la evaluación.');
    }


    /* =====================================================
       5. CALCULAR NOTA SOBRE 10
    ===================================================== */

    $calificacion = 0;

    if ($pesoTotal > 0) {
        $calificacion = ($pesoObtenido / $pesoTotal) * 10;
    }

    $calificacion = round($calificacion, 2);

    $aprobada = $calificacion >= $NOTA_APROBACION;


    /* =====================================================
       6. LIMPIAR RESPUESTAS ANTERIORES
    ===================================================== */

    $stmtEliminar = $pdo->prepare("
        DELETE pr
        FROM persona_respuesta pr

        INNER JOIN questionario q
            ON q.PK_quest = pr.FK_quest

        WHERE
            pr.FK_persona = :persona
            AND q.FK_induccion = :induccion
    ");

    $stmtEliminar->execute([
        ':persona' => $idPersona,
        ':induccion' => $id_induccion
    ]);


    /* =====================================================
       7. GUARDAR RESPUESTAS DEL INTENTO
    ===================================================== */

    $stmtInsertar = $pdo->prepare("
        INSERT INTO persona_respuesta (
            FK_quest,
            FK_persona,
            status_p_persona,
            fc_au_user_in,
            fc_aut_user_up,
            user_in_rp_aut
        ) VALUES (
            :quest,
            :persona,
            1,
            NOW(),
            NOW(),
            :usuario
        )
    ");

    foreach ($respuestasProcesadas as $seleccionadas) {

        foreach ($seleccionadas as $idOpcion) {

            $stmtInsertar->execute([
                ':quest' => $idOpcion,
                ':persona' => $idPersona,
                ':usuario' => $ci
            ]);

        }

    }


    /* =====================================================
       8. ACTUALIZAR ESTADO DE LA INDUCCIÓN
    ===================================================== */

    if ($aprobada) {

        // Estado 1 = Terminado.
        $stmtActualizar = $pdo->prepare("
            UPDATE induccion_persona
            SET
                FK_estado_induccion = :estado,
                avance_induccion = 100,
                material_status = 1,
                etapa = 'Completada',
                evaluacion_status = 1,
                calificacion_induccion = :calificacion,
                aut_us_up_in_pe = :usuario,
                fc_us_aut_up_in_pe = NOW()

            WHERE
                PK_in_per = :asignacion
                AND FK_persona = :persona
                AND FK_induccion = :induccion
        ");

        $stmtActualizar->execute([
            ':estado' => $ESTADO_TERMINADO,
            ':calificacion' => $calificacion,
            ':usuario' => $ci,
            ':asignacion' => $item_induc,
            ':persona' => $idPersona,
            ':induccion' => $id_induccion
        ]);

    } else {

        // Si reprueba, se permite volver a intentar.
        // Se mantiene el estado de ejecución.
        $stmtActualizar = $pdo->prepare("
            UPDATE induccion_persona
            SET
                avance_induccion = 50,
                material_status = 1,
                etapa = 'Evaluación',
                evaluacion_status = 0,
                calificacion_induccion = :calificacion,
                aut_us_up_in_pe = :usuario,
                fc_us_aut_up_in_pe = NOW()

            WHERE
                PK_in_per = :asignacion
                AND FK_persona = :persona
                AND FK_induccion = :induccion
        ");

        $stmtActualizar->execute([
            ':calificacion' => $calificacion,
            ':usuario' => $ci,
            ':asignacion' => $item_induc,
            ':persona' => $idPersona,
            ':induccion' => $id_induccion
        ]);

        // No conservar respuestas de un intento reprobado.
        $stmtEliminar->execute([
            ':persona' => $idPersona,
            ':induccion' => $id_induccion
        ]);

    }


    /* =====================================================
       9. CONFIRMAR TRANSACCIÓN
    ===================================================== */

    $pdo->commit();

    echo json_encode([
        'err' => false,
        'aprobada' => $aprobada,
        'calificacion' => $calificacion,
        'peso_obtenido' => $pesoObtenido,
        'peso_total' => $pesoTotal,
        'msg' => $aprobada
            ? 'Evaluación aprobada correctamente.'
            : 'Evaluación no aprobada. Puedes volver a intentarlo.'
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Guardar evaluación inducción: ' . $e->getMessage());

    http_response_code(400);

    echo json_encode([
        'err' => true,
        'msg' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);

}
