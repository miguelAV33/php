<?php
$resultados = "";
$textoOriginal = $_POST["texto"] ?? "";

function h($s)
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $texto = $textoOriginal;

    // Patrones
    $patronEmail = "/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/";
    $patronTelefono = "/\b(\+34\s?)?[6789]\d{2}[- ]?\d{3}[- ]?\d{3}\b/";

    // 1) preg_match()
    $primerEmail = null;
    if (preg_match($patronEmail, $texto, $match))
        $primerEmail = $match[0];

    // 2) preg_match_all() emails + teléfonos
    preg_match_all($patronEmail, $texto, $emailsAll);
    $emails = array_values(array_unique($emailsAll[0] ?? []));

    preg_match_all($patronTelefono, $texto, $telsAll);
    $telefonos = array_values(array_unique($telsAll[0] ?? []));

    // 3) preg_replace() censura teléfonos
    $textoCensurado = preg_replace($patronTelefono, "[TELEFONO OCULTO]", $texto);

    // Extra: normalizar teléfonos
    $telefonosNormalizados = [];
    foreach ($telefonos as $tel) {
        $soloDigitos = preg_replace("/\D+/", "", $tel);
        if (str_starts_with($soloDigitos, "34") && strlen($soloDigitos) >= 11) {
            $soloDigitos = substr($soloDigitos, 2);
        }
        $telefonosNormalizados[] = $soloDigitos;
    }
    $telefonosNormalizados = array_values(array_unique($telefonosNormalizados));

    // 4) preg_split() palabras
    $palabras = preg_split("/[\s,.;:\n\r\t]+/", $texto, -1, PREG_SPLIT_NO_EMPTY);

    // Extra: resaltar coincidencias en el texto (sobre texto escapado)
    $textoResaltado = h($texto);
    $textoResaltado = preg_replace($patronEmail, "<span class='hl hl-email'>$0</span>", $textoResaltado);
    $textoResaltado = preg_replace($patronTelefono, "<span class='hl hl-tel'>$0</span>", $textoResaltado);

    // Render resultados (bonito)
    $resultados .= "
        <div class='results-head'>
            <div>
                <h2>Resultados</h2>
                <p class='muted'>Se han analizado emails, teléfonos y palabras usando las funciones pedidas.</p>
            </div>
            <div class='badges'>
                <span class='badge'><span class='dot dot-email'></span> Emails: <b>" . count($emails) . "</b></span>
                <span class='badge'><span class='dot dot-tel'></span> Teléfonos: <b>" . count($telefonos) . "</b></span>
                <span class='badge'><span class='dot dot-words'></span> Palabras: <b>" . count($palabras) . "</b></span>
            </div>
        </div>

        <div class='grid'>
            <section class='panel'>
                <div class='panel-title'>
                    <h3>1) preg_match()</h3>
                    <span class='tag'>Primera coincidencia</span>
                </div>
                <div class='panel-body'>
    ";

    if ($primerEmail) {
        $resultados .= "<div class='ok'>✅ Primer email encontrado:</div><div class='mono pill'>" . h($primerEmail) . "</div>";
    } else {
        $resultados .= "<div class='warn'>❌ No se encontró ningún email.</div>";
    }

    $resultados .= "
                </div>
            </section>

            <section class='panel'>
                <div class='panel-title'>
                    <h3>2) preg_match_all()</h3>
                    <span class='tag'>Todas las coincidencias</span>
                </div>
                <div class='panel-body'>
                    <div class='split'>
                        <div>
                            <div class='subhead'><span class='dot dot-email'></span> Emails (" . count($emails) . ")</div>
    ";

    if ($emails) {
        $resultados .= "<ul class='list'>";
        foreach ($emails as $e)
            $resultados .= "<li><span class='mono'>" . h($e) . "</span></li>";
        $resultados .= "</ul>";
    } else {
        $resultados .= "<div class='muted'>No hay emails.</div>";
    }

    $resultados .= "
                        </div>
                        <div>
                            <div class='subhead'><span class='dot dot-tel'></span> Teléfonos (" . count($telefonos) . ")</div>
    ";

    if ($telefonos) {
        $resultados .= "<ul class='list'>";
        foreach ($telefonos as $t)
            $resultados .= "<li><span class='mono'>" . h($t) . "</span></li>";
        $resultados .= "</ul>";

        $resultados .= "<div class='subhead' style='margin-top:14px;'><span class='dot dot-tel'></span> Normalizados</div>";
        $resultados .= "<div class='chips'>";
        foreach ($telefonosNormalizados as $tn)
            $resultados .= "<span class='chip mono'>" . h($tn) . "</span>";
        $resultados .= "</div>";
    } else {
        $resultados .= "<div class='muted'>No hay teléfonos.</div>";
    }

    $resultados .= "
                        </div>
                    </div>
                </div>
            </section>

            <section class='panel'>
                <div class='panel-title'>
                    <h3>3) preg_replace()</h3>
                    <span class='tag'>Reemplazo / Censura</span>
                </div>
                <div class='panel-body'>
                    <div class='muted'>Texto con teléfonos censurados:</div>
                    <div class='box mono'>" . nl2br(h($textoCensurado)) . "</div>
                </div>
            </section>

            <section class='panel'>
                <div class='panel-title'>
                    <h3>4) preg_split()</h3>
                    <span class='tag'>Separación</span>
                </div>
                <div class='panel-body'>
                    <div class='muted'>Palabras separadas (" . count($palabras) . "):</div>
                    <div class='chips'>
    ";

    foreach ($palabras as $p)
        $resultados .= "<span class='chip'>" . h($p) . "</span>";

    $resultados .= "
                    </div>
                </div>
            </section>

            <section class='panel panel-wide'>
                <div class='panel-title'>
                    <h3>Texto resaltado</h3>
                    <span class='tag'>Visual</span>
                </div>
                <div class='panel-body'>
                    <div class='muted'>Emails y teléfonos marcados:</div>
                    <div class='box'>" . nl2br($textoResaltado) . "</div>
                </div>
            </section>
        </div>
    ";
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Regex PHP - Formulario Bonito</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=JetBrains+Mono:wght@400;600&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --bg1: #0b1020;
            --bg2: #141a33;
            --card: rgba(255, 255, 255, .08);
            --card2: rgba(255, 255, 255, .10);
            --stroke: rgba(255, 255, 255, .12);
            --text: rgba(255, 255, 255, .92);
            --muted: rgba(255, 255, 255, .68);
            --shadow: 0 18px 50px rgba(0, 0, 0, .35);

            --email: 52, 211, 153;
            /* verde */
            --tel: 96, 165, 250;
            /* azul */
            --words: 251, 191, 36;
            /* amarillo */
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Poppins, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(1000px 600px at 15% 10%, rgba(99, 102, 241, .28), transparent 60%),
                radial-gradient(900px 600px at 80% 20%, rgba(34, 197, 94, .18), transparent 60%),
                radial-gradient(900px 700px at 40% 90%, rgba(59, 130, 246, .22), transparent 60%),
                linear-gradient(180deg, var(--bg1), var(--bg2));
            padding: 34px 18px;
        }

        .container {
            max-width: 1080px;
            margin: 0 auto;
        }

        .hero {
            display: flex;
            gap: 18px;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .title {
            line-height: 1.05;
            margin: 0;
            font-size: 34px;
            letter-spacing: -0.6px;
        }

        .lead {
            margin: 10px 0 0;
            color: var(--muted);
            max-width: 70ch;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--stroke);
            border-radius: 18px;
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-inner {
            padding: 18px;
        }

        .toolbar {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 14px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, .14);
            background: rgba(255, 255, 255, .10);
            color: var(--text);
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: transform .08s ease, background .2s ease, border-color .2s ease;
        }

        .btn:hover {
            background: rgba(255, 255, 255, .14);
            border-color: rgba(255, 255, 255, .20);
        }

        .btn:active {
            transform: scale(.98);
        }

        .btn.primary {
            background: rgba(99, 102, 241, .22);
            border-color: rgba(99, 102, 241, .35);
        }

        .btn.primary:hover {
            background: rgba(99, 102, 241, .28);
            border-color: rgba(99, 102, 241, .50);
        }

        .icon {
            width: 18px;
            height: 18px;
            display: inline-block;
        }

        label {
            font-weight: 700;
            display: block;
            margin-bottom: 10px;
        }

        textarea {
            width: 100%;
            min-height: 180px;
            resize: vertical;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, .16);
            background: rgba(0, 0, 0, .22);
            color: var(--text);
            padding: 14px 14px;
            outline: none;
            font-size: 14px;
            font-family: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            transition: box-shadow .2s ease, border-color .2s ease;
        }

        textarea:focus {
            border-color: rgba(99, 102, 241, .55);
            box-shadow: 0 0 0 5px rgba(99, 102, 241, .18);
        }

        .hint {
            color: var(--muted);
            font-size: 13px;
            margin-left: 4px;
        }

        .example {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 16px;
            border: 1px dashed rgba(255, 255, 255, .16);
            background: rgba(255, 255, 255, .06);
            color: var(--muted);
            font-size: 13px;
        }

        /* Results */
        .results-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            flex-wrap: wrap;
        }

        .results-head h2 {
            margin: 0;
            font-size: 22px;
        }

        .muted {
            color: var(--muted);
            margin: 6px 0 0;
        }

        .badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .badge {
            display: inline-flex;
            gap: 10px;
            align-items: center;
            padding: 10px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, .14);
            background: rgba(255, 255, 255, .06);
            font-size: 13px;
            color: var(--muted);
        }

        .badge b {
            color: var(--text);
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 0 4px rgba(255, 255, 255, .06);
        }

        .dot-email {
            background: rgba(var(--email), 1);
        }

        .dot-tel {
            background: rgba(var(--tel), 1);
        }

        .dot-words {
            background: rgba(var(--words), 1);
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 14px;
            margin-top: 14px;
        }

        .panel {
            grid-column: span 6;
            background: var(--card2);
            border: 1px solid var(--stroke);
            border-radius: 18px;
            overflow: hidden;
        }

        .panel-wide {
            grid-column: span 12;
        }

        .panel-title {
            padding: 14px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, .10);
            background: rgba(255, 255, 255, .05);
        }

        .panel-title h3 {
            margin: 0;
            font-size: 15px;
            letter-spacing: .1px;
        }

        .tag {
            font-size: 12px;
            color: var(--muted);
            padding: 6px 10px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, .12);
            background: rgba(0, 0, 0, .18);
            white-space: nowrap;
        }

        .panel-body {
            padding: 14px;
        }

        .ok {
            color: rgba(var(--email), 1);
            font-weight: 700;
            margin-bottom: 10px;
        }

        .warn {
            color: rgba(var(--words), 1);
            font-weight: 700;
        }

        .mono {
            font-family: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        .pill {
            display: inline-block;
            padding: 10px 12px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, .14);
            background: rgba(0, 0, 0, .18);
        }

        .split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .subhead {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: var(--muted);
            font-weight: 700;
            font-size: 13px;
        }

        .list {
            margin: 0;
            padding-left: 18px;
            color: var(--text);
        }

        .list li {
            margin: 8px 0;
        }

        .box {
            margin-top: 10px;
            padding: 12px 12px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, .14);
            background: rgba(0, 0, 0, .18);
        }

        .chips {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .chip {
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, .14);
            background: rgba(255, 255, 255, .06);
            font-size: 13px;
        }

        .hl {
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, .12);
        }

        .hl-email {
            background: rgba(var(--email), .18);
            border-color: rgba(var(--email), .35);
        }

        .hl-tel {
            background: rgba(var(--tel), .16);
            border-color: rgba(var(--tel), .35);
        }

        .footer {
            text-align: center;
            margin-top: 18px;
            color: var(--muted);
            font-size: 12px;
        }

        @media (max-width: 900px) {
            .panel {
                grid-column: span 12;
            }

            .split {
                grid-template-columns: 1fr;
            }

            .title {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="hero">
            <div>
                <h1 class="title">Regex en PHP con Formulario</h1>
                <p class="lead">
                    Escribe un texto y el programa detecta <b>emails</b> y <b>teléfonos</b>, censura teléfonos, separa
                    palabras y muestra coincidencias resaltadas.
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-inner">
                <form method="POST">
                    <label for="texto">Texto a analizar</label>

                    <textarea id="texto" name="texto" placeholder="Ejemplo:
Hola, mi email es pepe@gmail.com y el otro es prueba@test.com.
Mi teléfono es 612-345-678 y también +34 612 345 678."><?php echo h($textoOriginal); ?></textarea>

                    <div class="toolbar">
                        <button class="btn primary" type="submit">
                            <span class="icon">🔎</span> Analizar
                        </button>
                        <a class="btn" href="<?php echo h($_SERVER['PHP_SELF']); ?>">
                            <span class="icon">🧼</span> Limpiar
                        </a>
                        <span class="hint">Formatos: <span class="mono">612345678</span> / <span class="mono">612 345
                                678</span> / <span class="mono">612-345-678</span> / <span class="mono">+34 612 345
                                678</span></span>
                    </div>

                    <div class="example">
                        <b>Texto de prueba:</b><br>
                        <span class="mono">
                            Email: pepe@gmail.com, otro: prueba@test.com<br>
                            Tel: 612345678, 612-345-678, +34 612 345 678
                        </span>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!empty($resultados)): ?>
            <div class="card" style="margin-top:14px;">
                <div class="card-inner">
                    <?php echo $resultados; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="footer">PHP + HTML + CSS • 4 funciones: preg_match, preg_match_all, preg_replace, preg_split</div>

    </div>
</body>

</html>