<?php
require_once __DIR__ . '/functions.php';

header('Cache-Control: no-store');
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Send commands to api.php using POST.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Govee Control</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<?php require __DIR__ . '/css.php'; ?>
</head>
<body>
<header>
    <div><h1>Govee Tree Floor Lamp</h1><small>LAN · <?= htmlspecialchars($lampIP) ?></small><p id="reading" role="status"></p></div>
    <div class="row">
        <button id="power1" onclick="send('power',1)">On</button>
        <button id="power0" onclick="send('power',0)">Off</button>
    </div>
</header>
<section>
    <div class="row"><h2>Lamp heads</h2><button onclick="applyHeads()">Apply all</button></div>
    <p>On reload, controls show the last settings sent from here.</p>
    <?php foreach (['Top', 'Middle', 'Bottom'] as $index => $label): ?>
    <div class="head">
        <input type="color" aria-label="<?= $label ?> color" value="<?= ['#ffad60','#c197ff','#69cbff'][$index] ?>">
        <strong><?= $label ?><small class="source" style="display:block;font-weight:400">Default</small></strong>
        <input type="range" min="0" max="100" value="100" aria-label="<?= $label ?> brightness">
        <output>100%</output>
        <div class="temperatures" role="group" aria-label="<?= $label ?> color mode">
            <button data-kelvin="0">RGB</button>
            <?php foreach (WHITE_PRESETS as $temp => $swatch): ?>
            <button data-kelvin="<?= $temp ?>" style="--tint:<?= $swatch ?>"><?= $temp ?> K</button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</section>
<section>
    <h2>Snapshots</h2>
    <p id="selection" role="status">Load a snapshot to edit it.</p>
    <form class="row" id="create">
        <input id="name" aria-label="Snapshot name" placeholder="Snapshot name" maxlength="60" required>
        <button class="primary">Save new</button>
    </form>
    <div id="snapshots"></div>
</section>
<div id="status" role="status">Ready</div>
<?php require __DIR__ . '/js.php'; ?>
</body>
</html>
