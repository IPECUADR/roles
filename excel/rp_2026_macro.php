
<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

$respuesta = json_decode($_POST['respuesta'] ?? '[]', true);
$resumen = json_decode($_POST['resumen'] ?? '{}', true);

if (!is_array($respuesta) || !is_array($resumen)) {
    http_response_code(400);
    exit('Datos inválidos');
}

/* =========================
   FUNCIONES
========================= */

function limpiarExcel($valor) {

    $valor = trim((string) $valor);

    if (preg_match('/^[=+\-@\t\r]/', $valor)) {
        return "'" . $valor;
    }

    return $valor;
}

function datoExcel($valor) {

    return htmlspecialchars(
        limpiarExcel($valor),
        ENT_QUOTES,
        'UTF-8'
    );
}

function numeroExcel($valor) {

    return number_format((float) ($valor ?? 0), 2, '.', '');
}

function clasificarResultado($valor) {

    $valor = (float) ($valor ?? 0);

    if ($valor < 0 || $valor > 125) {
        return [
            'nombre' => 'FUERA DE ESCALA',
            'color' => '#667085',
            'fondo' => '#EAECF0'
        ];
    }

    if ($valor >= 100) {
        return [
            'nombre' => 'SOBRESALIENTE',
            'color' => '#217346',
            'fondo' => '#E2F0D9'
        ];
    }

    if ($valor >= 80) {
        return [
            'nombre' => 'CUMPLE CON LAS EXPECTATIVAS',
            'color' => '#245A91',
            'fondo' => '#DDEBF7'
        ];
    }

    if ($valor >= 70) {
        return [
            'nombre' => 'NECESITA MEJORAR',
            'color' => '#9C6500',
            'fondo' => '#FFF2CC'
        ];
    }

    return [
        'nombre' => 'NO CUMPLE',
        'color' => '#C00000',
        'fondo' => '#FCE4D6'
    ];
}

/* =========================
   RESUMEN
========================= */

$total = count($respuesta);

$clasificaciones = [
    'SOBRESALIENTE' => [
        'cantidad' => (int) ($resumen['sobresaliente'] ?? 0),
        'color' => '#217346',
        'fondo' => '#E2F0D9'
    ],
    'CUMPLE CON LAS EXPECTATIVAS' => [
        'cantidad' => (int) ($resumen['cumple'] ?? 0),
        'color' => '#245A91',
        'fondo' => '#DDEBF7'
    ],
    'NECESITA MEJORAR' => [
        'cantidad' => (int) ($resumen['mejorar'] ?? 0),
        'color' => '#9C6500',
        'fondo' => '#FFF2CC'
    ],
    'NO CUMPLE' => [
        'cantidad' => (int) ($resumen['no_cumple'] ?? 0),
        'color' => '#C00000',
        'fondo' => '#FCE4D6'
    ],
    'FUERA DE ESCALA' => [
        'cantidad' => (int) ($resumen['fuera_escala'] ?? 0),
        'color' => '#667085',
        'fondo' => '#EAECF0'
    ]
];

$tipos = [
    'AUTOEVALUACIÓN' => (int) ($resumen['auto'] ?? 0),
    'EVALUACIÓN DE JEFE' => (int) ($resumen['jefe'] ?? 0),
    'EVALUACIÓN DE PARES' => (int) ($resumen['pares'] ?? 0)
];

/* =========================
   RESULTADO GLOBAL COMPAÑÍA
   CONSOLIDADO DE AMBAS MODALIDADES
========================= */

$promedios = [
    'kpi' => 0,
    'hse' => 0,
    'competencias' => 0,
    'final' => 0
];

if ($total > 0) {

    foreach ($respuesta as $item) {

        $promedios['kpi'] += (float) ($item['TOTAL_KPI'] ?? 0);

        $promedios['hse'] += (float) ($item['TOTAL_HSE'] ?? 0);

        $promedios['competencias'] += (float) ($item['TOTAL_COMPETENCIAS'] ?? 0);

        $promedios['final'] += (float) ($item['TOTAL_EVALUACION'] ?? 0);
    }

    foreach ($promedios as $campo => $valor) {

        $promedios[$campo] = round($valor / $total, 2);
    }
}

/* =========================
   FUNCIONES PARA GRÁFICOS
========================= */

function porcentajeBarra($cantidad, $total) {

    if ($total <= 0) {
        return 0;
    }

    return min(100, round(($cantidad / $total) * 100, 2));
}

function barraExcel($porcentaje, $color) {

    $porcentaje = max(0, min(100, (float) $porcentaje));

    $ancho = max(0, min(100, $porcentaje));

    return '
        <table width="100%" cellpadding="0" cellspacing="0"
               style="border-collapse:collapse;">
            <tr>
                <td width="' . $ancho . '%"
                    height="15"
                    style="background-color:' . $color . ';">
                    &nbsp;
                </td>
                <td style="background-color:#EDF1F5;">&nbsp;</td>
            </tr>
        </table>
    ';
}

$fecha = date('d/m/Y');
$hora = date('H:i');

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');

header('Content-Disposition: attachment; filename="Reporte_Valoracion_Desempeno_2026.xls"');

header('Cache-Control: no-store');

echo "\xEF\xBB\xBF";

?>

<html>
<head>
<meta charset="UTF-8">

<style>

    body {
        font-family: Arial, sans-serif;
        color: #263445;
        font-size: 10px;
    }

    table {
        border-collapse: collapse;
        width: 100%;
    }

    .principal {
        background-color: #142D4E;
        color: #FFFFFF;
        font-size: 19px;
        font-weight: bold;
        text-align: center;
        height: 45px;
    }

    .secundario {
        background-color: #24476B;
        color: #FFFFFF;
        font-size: 12px;
        font-weight: bold;
        text-align: center;
        height: 30px;
    }

    .seccion {
        background-color: #E9EFF5;
        color: #17365D;
        font-weight: bold;
        height: 27px;
    }

    .introduccion {
        background-color: #F7F9FC;
        color: #46576A;
        font-size: 11px;
        height: 55px;
        vertical-align: middle;
    }

    .resumen-titulo {
        background-color: #E9EFF5;
        color: #526579;
        font-weight: bold;
        text-align: center;
        height: 27px;
    }

    .resumen-valor {
        background-color: #F7F9FC;
        color: #17365D;
        font-size: 22px;
        font-weight: bold;
        text-align: center;
        height: 40px;
    }

    .resumen-detalle {
        background-color: #F7F9FC;
        color: #66788A;
        font-size: 10px;
        text-align: center;
        height: 23px;
    }

    .tabla-encabezado {
        background-color: #24476B;
        color: #FFFFFF;
        font-weight: bold;
        text-align: center;
        height: 32px;
    }

    .dato {
        border: 1px solid #DCE3EB;
        height: 26px;
    }

    .centro {
        text-align: center;
    }

    .resultado {
        font-weight: bold;
        text-align: center;
        border: 1px solid #DCE3EB;
    }

    .clasificacion {
        font-weight: bold;
        text-align: center;
        border: 1px solid #DCE3EB;
        font-size: 9px;
    }

    .leyenda {
        font-weight: bold;
        text-align: center;
        height: 28px;
        border: 1px solid #DCE3EB;
    }

    .nota {
        background-color: #F7F9FC;
        color: #526579;
        font-size: 10px;
        height: 43px;
        vertical-align: middle;
    }

    .pie {
        color: #718096;
        font-size: 9px;
        text-align: right;
    }

    .espacio {
        height: 15px;
    }

    .grafico-titulo {
        background-color: #24476B;
        color: #FFFFFF;
        font-weight: bold;
        height: 28px;
    }

    .grafico-dato {
        border-bottom: 1px solid #DCE3EB;
        height: 24px;
    }

</style>

</head>

<body>

<table>

    <!-- ENCABEZADO -->

    <tr>
        <td colspan="9" class="principal">
            KLUANE DRILLING ECUADOR S.A.
        </td>
    </tr>

    <tr>
        <td colspan="9" class="secundario">
            REPORTE INSTITUCIONAL DE VALORACIÓN DEL DESEMPEÑO | 2026
        </td>
    </tr>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- INTRODUCCIÓN -->

    <tr>
        <td colspan="9" class="seccion">
            INFORME DE RESULTADOS
        </td>
    </tr>

    <tr>
        <td colspan="9" class="introduccion">
            El presente informe consolida los resultados del proceso de
            Valoración del Desempeño 2026 de Kluane Drilling Ecuador S.A.
            Su propósito es proporcionar una visión integral del desempeño
            de los colaboradores, considerando los indicadores KPI,
            los resultados HSE y la evaluación de competencias.
            Esta información constituye un insumo para el seguimiento,
            análisis y fortalecimiento de la gestión del talento humano.
        </td>
    </tr>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- RESUMEN EJECUTIVO -->

    <tr>
        <td colspan="9" class="seccion">
            RESUMEN EJECUTIVO | RESULTADOS DE COMPAÑÍA
        </td>
    </tr>

    <tr>
        <td colspan="9" class="resumen-titulo">
            TOTAL DE COLABORADORES EVALUADOS
        </td>
    </tr>

    <tr>
        <td colspan="9" class="resumen-valor">
            <?= $total ?>
        </td>
    </tr>

    <tr>
        <td colspan="9" class="resumen-detalle">
            Colaboradores incluidos en el consolidado institucional
        </td>
    </tr>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- INDICADORES GENERALES -->

    <tr class="tabla-encabezado">
        <td colspan="3">TOTAL PARTICIPACIONES</td>
        <td colspan="2">REGISTROS DE CRITERIOS</td>
        <td colspan="2">EVALUACIÓN INTEGRAL</td>
        <td colspan="2">SOLO JEFE</td>
    </tr>

    <tr>
        <td colspan="3" class="resumen-valor">
            <?= (int) ($resumen['total_evaluaciones'] ?? 0) ?>
        </td>

        <td colspan="2" class="resumen-valor">
            <?= (int) ($resumen['total_registros_evaluacion'] ?? 0) ?>
        </td>

        <td colspan="2" class="resumen-valor">
            <?= (int) ($resumen['integral'] ?? 0) ?>
        </td>

        <td colspan="2" class="resumen-valor">
            <?= (int) ($resumen['solo_jefe'] ?? 0) ?>
        </td>
    </tr>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- RESULTADO GLOBAL COMPAÑÍA -->

    <tr>
        <td colspan="9" class="seccion">
            RESULTADO GLOBAL DE COMPAÑÍA | CONSOLIDADO DE AMBAS EVALUACIONES
        </td>
    </tr>

    <tr class="tabla-encabezado">
        <td colspan="2">INDICADOR</td>
        <td colspan="2">RESULTADO PROMEDIO</td>
        <td colspan="5">DESCRIPCIÓN</td>
    </tr>

    <tr>
        <td colspan="2" class="grafico-dato">
            KPI
        </td>

        <td colspan="2" class="resumen-valor">
            <?= numeroExcel($promedios['kpi']) ?>%
        </td>

        <td colspan="5" class="grafico-dato">
            Promedio institucional de cumplimiento de indicadores KPI.
        </td>
    </tr>

    <tr>
        <td colspan="2" class="grafico-dato">
            HSE
        </td>

        <td colspan="2" class="resumen-valor">
            <?= numeroExcel($promedios['hse']) ?>%
        </td>

        <td colspan="5" class="grafico-dato">
            Promedio institucional de gestión HSE.
        </td>
    </tr>

    <tr>
        <td colspan="2" class="grafico-dato">
            COMPETENCIAS
        </td>

        <td colspan="2" class="resumen-valor">
            <?= numeroExcel($promedios['competencias']) ?>%
        </td>

        <td colspan="5" class="grafico-dato">
            Promedio institucional de evaluación de competencias.
        </td>
    </tr>

    <?php

        $clasificacionGlobal = clasificarResultado($promedios['final']);

    ?>

    <tr>
        <td colspan="2" class="tabla-encabezado">
            RESULTADO GLOBAL
        </td>

        <td colspan="2" class="resumen-valor"
            style="background-color:<?= $clasificacionGlobal['fondo'] ?>;
                   color:<?= $clasificacionGlobal['color'] ?>;">
            <?= numeroExcel($promedios['final']) ?>%
        </td>

        <td colspan="5" class="resultado"
            style="background-color:<?= $clasificacionGlobal['fondo'] ?>;
                   color:<?= $clasificacionGlobal['color'] ?>;">
            <?= $clasificacionGlobal['nombre'] ?>
        </td>
    </tr>

    <tr>
        <td colspan="9" class="resumen-detalle">
            Promedio general de los resultados individuales de todos los colaboradores,
            incluyendo evaluación integral y evaluación únicamente de jefe.
        </td>
    </tr>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- PARTICIPACIÓN POR EVALUACIÓN -->

    <tr>
        <td colspan="9" class="seccion">
            PARTICIPACIÓN POR TIPO DE EVALUACIÓN
        </td>
    </tr>

    <tr class="tabla-encabezado">
        <td colspan="2">TIPO DE EVALUACIÓN</td>
        <td colspan="2">PARTICIPACIONES</td>
        <td colspan="5">REPRESENTACIÓN GRÁFICA</td>
    </tr>

    <?php

    $coloresTipos = [
        'AUTOEVALUACIÓN' => '#245A91',
        'EVALUACIÓN DE JEFE' => '#217346',
        'EVALUACIÓN DE PARES' => '#D58B18'
    ];

    foreach ($tipos as $nombre => $cantidad):

        $porcentaje = porcentajeBarra(
            $cantidad,
            $resumen['total_evaluaciones'] ?? 0
        );

    ?>

    <tr>
        <td colspan="2" class="grafico-dato">
            <?= $nombre ?>
        </td>

        <td colspan="2" class="grafico-dato centro">
            <?= $cantidad ?>
        </td>

        <td colspan="5" class="grafico-dato">
            <?= barraExcel(
                $porcentaje,
                $coloresTipos[$nombre]
            ) ?>
            <span><?= $porcentaje ?>%</span>
        </td>
    </tr>

    <?php endforeach; ?>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- DISTRIBUCIÓN DE RESULTADOS -->

    <tr>
        <td colspan="9" class="seccion">
            DISTRIBUCIÓN POR NIVEL DE DESEMPEÑO
        </td>
    </tr>

    <tr class="tabla-encabezado">
        <td colspan="2">CLASIFICACIÓN</td>
        <td colspan="2">COLABORADORES</td>
        <td colspan="5">REPRESENTACIÓN GRÁFICA</td>
    </tr>

    <?php foreach ($clasificaciones as $nombre => $item):

        $porcentaje = porcentajeBarra(
            $item['cantidad'],
            $total
        );

    ?>

    <tr>
        <td colspan="2" class="grafico-dato"
            style="background-color:<?= $item['fondo'] ?>;
                   color:<?= $item['color'] ?>;
                   font-weight:bold;">
            <?= $nombre ?>
        </td>

        <td colspan="2" class="grafico-dato centro">
            <?= $item['cantidad'] ?>
        </td>

        <td colspan="5" class="grafico-dato">
            <?= barraExcel(
                $porcentaje,
                $item['color']
            ) ?>
            <span><?= $porcentaje ?>%</span>
        </td>
    </tr>

    <?php endforeach; ?>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- DETALLE DE RESULTADOS -->

    <tr>
        <td colspan="9" class="seccion">
            DETALLE DE RESULTADOS POR COLABORADOR
        </td>
    </tr>

    <tr class="tabla-encabezado">
        <td>N.º</td>
        <td>ID</td>
        <td>NOMBRES</td>
        <td>APELLIDOS</td>
        <td>CARGO</td>
        <td>MODALIDAD</td>
        <td>KPI</td>
        <td>HSE</td>
        <td>COMPETENCIAS</td>
    </tr>

    <?php foreach ($respuesta as $i => $item): ?>

        <?php

            $valor = (float) ($item['TOTAL_EVALUACION'] ?? 0);

            $clasificacion = clasificarResultado($valor);

        ?>

        <tr style="<?= $i % 2 !== 0 ? 'background-color:#F5F8FB;' : '' ?>">

            <td class="dato centro">
                <?= $i + 1 ?>
            </td>

            <td class="dato centro"
                style="mso-number-format:'\@';">
                <?= datoExcel($item['PK_persona'] ?? '') ?>
            </td>

            <td class="dato">
                <?= datoExcel($item['nom_p'] ?? '') ?>
            </td>

            <td class="dato">
                <?= datoExcel($item['ap_p'] ?? '') ?>
            </td>

            <td class="dato">
                <?= datoExcel($item['cargo'] ?? '') ?>
            </td>

            <td class="dato centro">
                <?= datoExcel($item['MODALIDAD_EVALUACION'] ?? '') ?>
            </td>

            <td class="dato centro">
                <?= numeroExcel($item['TOTAL_KPI'] ?? 0) ?>
            </td>

            <td class="dato centro">
                <?= numeroExcel($item['TOTAL_HSE'] ?? 0) ?>
            </td>

            <td class="dato centro">
                <?= numeroExcel($item['TOTAL_COMPETENCIAS'] ?? 0) ?>
            </td>

        </tr>

    <?php endforeach; ?>

    <!-- VALORACIÓN FINAL -->

    <tr>
        <td colspan="9" class="seccion">
            VALORACIÓN FINAL Y CLASIFICACIÓN
        </td>
    </tr>

    <tr class="tabla-encabezado">
        <td>N.º</td>
        <td>ID</td>
        <td colspan="3">COLABORADOR</td>
        <td colspan="2">VALORACIÓN FINAL</td>
        <td colspan="2">CLASIFICACIÓN</td>
    </tr>

    <?php foreach ($respuesta as $i => $item):

        $valor = (float) ($item['TOTAL_EVALUACION'] ?? 0);
        $clasificacion = clasificarResultado($valor);

    ?>

    <tr>
        <td class="dato centro">
            <?= $i + 1 ?>
        </td>

        <td class="dato centro">
            <?= datoExcel($item['PK_persona'] ?? '') ?>
        </td>

        <td colspan="3" class="dato">
            <?= datoExcel(
                ($item['nom_p'] ?? '') . ' ' . ($item['ap_p'] ?? '')
            ) ?>
        </td>

        <td colspan="2" class="resultado"
            style="background-color:<?= $clasificacion['fondo'] ?>;
                   color:<?= $clasificacion['color'] ?>;">
            <?= numeroExcel($valor) ?>
        </td>

        <td colspan="2" class="clasificacion"
            style="background-color:<?= $clasificacion['fondo'] ?>;
                   color:<?= $clasificacion['color'] ?>;">
            <?= $clasificacion['nombre'] ?>
        </td>
    </tr>

    <?php endforeach; ?>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- ESCALA -->

    <tr>
        <td colspan="9" class="seccion">
            ESCALA INSTITUCIONAL DE VALORACIÓN
        </td>
    </tr>

    <tr class="tabla-encabezado">
        <td colspan="3">RANGO DE RESULTADO</td>
        <td colspan="6">NIVEL DE DESEMPEÑO</td>
    </tr>

    <tr>
        <td colspan="3" class="leyenda"
            style="background-color:#E2F0D9;color:#217346;">
            100% - 125%
        </td>

        <td colspan="6" class="leyenda"
            style="background-color:#E2F0D9;color:#217346;">
            SOBRESALIENTE
        </td>
    </tr>

    <tr>
        <td colspan="3" class="leyenda"
            style="background-color:#DDEBF7;color:#245A91;">
            80% - 99.99%
        </td>

        <td colspan="6" class="leyenda"
            style="background-color:#DDEBF7;color:#245A91;">
            CUMPLE CON LAS EXPECTATIVAS
        </td>
    </tr>

    <tr>
        <td colspan="3" class="leyenda"
            style="background-color:#FFF2CC;color:#9C6500;">
            70% - 79.99%
        </td>

        <td colspan="6" class="leyenda"
            style="background-color:#FFF2CC;color:#9C6500;">
            NECESITA MEJORAR
        </td>
    </tr>

    <tr>
        <td colspan="3" class="leyenda"
            style="background-color:#FCE4D6;color:#C00000;">
            0% - 69.99%
        </td>

        <td colspan="6" class="leyenda"
            style="background-color:#FCE4D6;color:#C00000;">
            NO CUMPLE
        </td>
    </tr>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- METODOLOGÍA -->

    <tr>
        <td colspan="9" class="seccion">
            METODOLOGÍA Y CONSIDERACIONES
        </td>
    </tr>

    <tr>
        <td colspan="9" class="nota">
            La valoración final considera KPI (40%), HSE (30%) y
            Competencias (30%). Para la evaluación integral se utilizan
            los resultados de autoevaluación, jefe y pares según las
            ponderaciones configuradas en el proceso. Para colaboradores
            con evaluación únicamente de jefe se utiliza el resultado
            del jefe al 100% en cada componente. La clasificación se
            determina automáticamente según la escala institucional 2026.
            El resultado global de compañía corresponde al promedio de
            las valoraciones individuales de ambas modalidades.
        </td>
    </tr>

    <tr>
        <td colspan="9" class="espacio">&nbsp;</td>
    </tr>

    <!-- PIE -->

    <tr>
        <td colspan="5" class="pie">
            Documento generado automáticamente por el sistema institucional.
        </td>

        <td colspan="4" class="pie">
            Fecha: <?= $fecha ?> | Hora: <?= $hora ?>
        </td>
    </tr>

    <tr>
        <td colspan="9" class="pie">
            KLUANE DRILLING ECUADOR S.A. | VALORACIÓN DEL DESEMPEÑO 2026
        </td>
    </tr>

</table>

</body>
</html>
