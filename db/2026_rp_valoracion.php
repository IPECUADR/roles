
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'err' => true,
        'msg' => 'Método no permitido',
        'data' => []
    ]);

    exit;
}

require_once '../sys/sys.conf.php';

try {

    $sql = "

        SELECT
            resultados.*,

            (
                resultados.TOTAL_HSE * 0.30 +
                resultados.TOTAL_COMPETENCIAS * 0.30 +
                resultados.TOTAL_KPI * 0.40
            ) AS TOTAL_EVALUACION

        FROM (

            SELECT
                calculos.*,

                /* RESULTADO HSE */
                CASE
                    WHEN calculos.TOTAL_TIPOS_EVALUACION = 1
                    THEN calculos.JEFE_HSE_100
                    ELSE calculos.AUTO_HSE + calculos.JEFE_HSE
                END AS TOTAL_HSE,

                /* RESULTADO COMPETENCIAS */
                CASE
                    WHEN calculos.TOTAL_TIPOS_EVALUACION = 1
                    THEN calculos.JEFE_COMPETENCIAS_100
                    ELSE
                        calculos.AUTO_COMPETENCIAS +
                        calculos.JEFE_COMPETENCIAS +
                        calculos.PARES_COMPETENCIAS
                END AS TOTAL_COMPETENCIAS,

                /* RESULTADO KPI */
                CASE
                    WHEN calculos.TOTAL_TIPOS_EVALUACION = 1
                    THEN calculos.JEFE_KPI_100
                    ELSE calculos.AUTO_KPI + calculos.JEFE_KPI
                END AS TOTAL_KPI,

                /* MODALIDAD */
                CASE
                    WHEN calculos.TOTAL_TIPOS_EVALUACION = 1
                    THEN 'EVALUACIÓN DE JEFE'
                    ELSE 'EVALUACIÓN INTEGRAL'
                END AS MODALIDAD_EVALUACION

            FROM (

                SELECT

                    persona.PK_persona,
                    persona.nom_p,
                    persona.ap_p,
                    cargo.cargo_cg AS cargo,

                    /* =========================
                       HSE - BASE 13
                    ========================= */

                    COALESCE(AVG(CASE
                        WHEN ev.FK_base_clf = 13
                         AND ev.FK_t_evaluacion = 1
                        THEN ev.rp_ev_v_ds
                    END), 0) * 0.25 AS AUTO_HSE,

                    COALESCE(AVG(CASE
                        WHEN ev.FK_base_clf = 13
                         AND ev.FK_t_evaluacion = 2
                        THEN ev.rp_ev_v_ds
                    END), 0) * 0.75 AS JEFE_HSE,

                    COALESCE(AVG(CASE
                        WHEN ev.FK_base_clf = 13
                         AND ev.FK_t_evaluacion = 2
                        THEN ev.rp_ev_v_ds
                    END), 0) AS JEFE_HSE_100,

                    /* =========================
                       COMPETENCIAS - BASE 1 A 12
                    ========================= */

                    COALESCE(AVG(CASE
                        WHEN ev.FK_base_clf BETWEEN 1 AND 12
                         AND ev.FK_t_evaluacion = 1
                        THEN ev.rp_ev_v_ds
                    END), 0) * 0.25 AS AUTO_COMPETENCIAS,

                    COALESCE(AVG(CASE
                        WHEN ev.FK_base_clf BETWEEN 1 AND 12
                         AND ev.FK_t_evaluacion = 2
                        THEN ev.rp_ev_v_ds
                    END), 0) * 0.75 AS JEFE_COMPETENCIAS,

                    COALESCE(AVG(CASE
                        WHEN ev.FK_base_clf BETWEEN 1 AND 12
                         AND ev.FK_t_evaluacion = 2
                        THEN ev.rp_ev_v_ds
                    END), 0) AS JEFE_COMPETENCIAS_100,

                    COALESCE(AVG(CASE
                        WHEN ev.FK_base_clf BETWEEN 1 AND 12
                         AND ev.FK_t_evaluacion = 3
                        THEN ev.rp_ev_v_ds
                    END), 0) * 0.05 AS PARES_COMPETENCIAS,

                    /* =========================
                       KPI - BASE 14
                    ========================= */

                    COALESCE(SUM(CASE
                        WHEN ev.FK_base_clf = 14
                         AND ev.FK_t_evaluacion = 1
                        THEN
                            (ev.rp_ev_v_ds * ev.pnd_clf_ev / 100) * 0.20
                        ELSE 0
                    END), 0) AS AUTO_KPI,

                    COALESCE(SUM(CASE
                        WHEN ev.FK_base_clf = 14
                         AND ev.FK_t_evaluacion = 2
                        THEN
                            (ev.rp_ev_v_ds * ev.pnd_clf_ev / 100) * 0.80
                        ELSE 0
                    END), 0) AS JEFE_KPI,

                    COALESCE(SUM(CASE
                        WHEN ev.FK_base_clf = 14
                         AND ev.FK_t_evaluacion = 2
                        THEN
                            ev.rp_ev_v_ds * ev.pnd_clf_ev / 100
                        ELSE 0
                    END), 0) AS JEFE_KPI_100,

                    /* =========================
                       CONTROL DE EVALUACIONES
                    ========================= */

                    COUNT(DISTINCT ev.FK_t_evaluacion)
                        AS TOTAL_TIPOS_EVALUACION,

                    MAX(CASE
                        WHEN ev.FK_t_evaluacion = 1 THEN 1
                        ELSE 0
                    END) AS EXISTE_AUTO,

                    MAX(CASE
                        WHEN ev.FK_t_evaluacion = 2 THEN 1
                        ELSE 0
                    END) AS EXISTE_JEFE,

                    MAX(CASE
                        WHEN ev.FK_t_evaluacion = 3 THEN 1
                        ELSE 0
                    END) AS EXISTE_PARES,

                    COUNT(*) AS TOTAL_REGISTROS_EVALUACION

                FROM ev_v_des ev

                INNER JOIN persona
                    ON persona.PK_persona = ev.ci_colaborador

                INNER JOIN cargo
                    ON cargo.PK_cg = persona.FK_cg

                WHERE ev.FK_base_clf BETWEEN 1 AND 14
                  AND ev.FK_t_evaluacion IN (1, 2, 3)

                GROUP BY
                    persona.PK_persona,
                    persona.nom_p,
                    persona.ap_p,
                    cargo.cargo_cg

                /* DEBE EXISTIR EVALUACIÓN DE JEFE */
                HAVING MAX(
                    CASE
                        WHEN ev.FK_t_evaluacion = 2 THEN 1
                        ELSE 0
                    END
                ) = 1

            ) AS calculos

        ) AS resultados

        ORDER BY resultados.ap_p, resultados.nom_p

    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* =========================
       RESUMEN DE COMPAÑÍA
    ========================= */

    $resumen = [
        'total_colaboradores' => count($data),
        'total_evaluaciones' => 0,
        'total_registros_evaluacion' => 0,

        'auto' => 0,
        'jefe' => 0,
        'pares' => 0,

        'integral' => 0,
        'solo_jefe' => 0,

        'sobresaliente' => 0,
        'cumple' => 0,
        'mejorar' => 0,
        'no_cumple' => 0,
        'fuera_escala' => 0
    ];

    foreach ($data as $item) {

        $resumen['total_evaluaciones'] +=
            (int) $item['TOTAL_TIPOS_EVALUACION'];

        $resumen['total_registros_evaluacion'] +=
            (int) $item['TOTAL_REGISTROS_EVALUACION'];

        $resumen['auto'] += (int) $item['EXISTE_AUTO'];
        $resumen['jefe'] += (int) $item['EXISTE_JEFE'];
        $resumen['pares'] += (int) $item['EXISTE_PARES'];

        if ($item['TOTAL_TIPOS_EVALUACION'] == 1) {
            $resumen['solo_jefe']++;
        } else {
            $resumen['integral']++;
        }

        $valor = (float) $item['TOTAL_EVALUACION'];

        if ($valor < 0 || $valor > 125) {
            $resumen['fuera_escala']++;
        } elseif ($valor >= 100) {
            $resumen['sobresaliente']++;
        } elseif ($valor >= 80) {
            $resumen['cumple']++;
        } elseif ($valor >= 70) {
            $resumen['mejorar']++;
        } else {
            $resumen['no_cumple']++;
        }
    }

    echo json_encode([
        'err' => false,
        'msg' => 'Reporte consultado correctamente',
        'resumen' => $resumen,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'err' => true,
        'msg' => 'Error al consultar los resultados',
        'data' => [],
        'resumen' => []
    ], JSON_UNESCAPED_UNICODE);
}
