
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

$id_induccion = (int) ($_POST['id_induccion'] ?? 0);
$item_induc = (int) ($_POST['item_induc'] ?? 0);

if (!$ci || !$id_induccion || !$item_induc) {
    echo json_encode([
        'err' => true,
        'msg' => 'Sesión o identificadores no válidos'
    ]);
    exit;
}

try {

    // Validar que la asignación pertenezca al colaborador
    // y corresponda a la inducción solicitada.
    $validar = $pdo->prepare("
        SELECT ip.PK_in_per
        FROM induccion_persona ip
        INNER JOIN persona p
            ON p.PK_persona = ip.FK_persona
        WHERE
            ip.PK_in_per = :asignacion
            AND ip.FK_induccion = :induccion
            AND p.ci_p = :ci
        LIMIT 1
    ");

    $validar->execute([
        ':asignacion' => $item_induc,
        ':induccion' => $id_induccion,
        ':ci' => $ci
    ]);

    if (!$validar->fetchColumn()) {
        echo json_encode([
            'err' => true,
            'msg' => 'La inducción no pertenece al colaborador.'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT
            p.PK_pregunta AS id,
            p.pregunta,
            p.des_pregunta,

            q.PK_quest AS id_opcion,
            q.opcion_quest AS texto,

            (
                SELECT COUNT(*)
                FROM questionario qc
                WHERE
                    qc.FK_pregunta = p.PK_pregunta
                    AND qc.FK_induccion = q.FK_induccion
                    AND qc.status_quest = 1
                    AND qc.FK_v_vr = 1
                    AND qc.peso_quest > 0
            ) AS cantidad_correctas

        FROM preguntas p

        INNER JOIN questionario q
            ON q.FK_pregunta = p.PK_pregunta

        WHERE
            q.FK_induccion = :induccion
            AND q.status_quest = 1

            AND EXISTS (
                SELECT 1
                FROM questionario qc
                WHERE
                    qc.FK_pregunta = p.PK_pregunta
                    AND qc.FK_induccion = q.FK_induccion
                    AND qc.status_quest = 1
                    AND qc.FK_v_vr = 1
                    AND qc.peso_quest > 0
            )

        ORDER BY
            p.PK_pregunta,
            q.PK_quest
    ");

    $stmt->execute([
        ':induccion' => $id_induccion
    ]);

    $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $preguntas = [];

    foreach ($resultado as $item) {

        $idPregunta = (int) $item['id'];

        if (!isset($preguntas[$idPregunta])) {

            $preguntas[$idPregunta] = [
                'id' => $idPregunta,
                'pregunta' => $item['pregunta'],
                'des_pregunta' => $item['des_pregunta'],
                'cantidad_correctas' => (int) $item['cantidad_correctas'],
                'opciones' => []
            ];

        }

        $preguntas[$idPregunta]['opciones'][] = [
            'id' => (int) $item['id_opcion'],
            'texto' => $item['texto']
        ];

    }

    echo json_encode([
        'err' => false,
        'preguntas' => array_values($preguntas)
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    error_log('Cargar preguntas inducción: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'err' => true,
        'msg' => 'Error al consultar las preguntas.'
    ]);

}
