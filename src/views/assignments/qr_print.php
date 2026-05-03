<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($pageTitle) ?></title>
<script src="/assets/js/qrcode.min.js"></script>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: system-ui, sans-serif; background: #fff; color: #000; }

/* Print grid — 3 per row, cut lines */
.qr-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0;
}
.qr-card {
    border: 1px dashed #ccc;
    padding: 1.25rem .75rem 1rem;
    text-align: center;
    page-break-inside: avoid;
    break-inside: avoid;
}
.qr-canvas { display: block; margin: 0 auto; }
.qr-student {
    font-size: 1rem;
    font-weight: 700;
    margin-top: .6rem;
    word-break: break-word;
}
.qr-assignment {
    font-size: .75rem;
    color: #555;
    margin-top: .15rem;
}
.qr-code {
    margin-top: .5rem;
    font-size: 1.1rem;
    font-weight: 800;
    letter-spacing: .12em;
    font-family: monospace;
}
.qr-url {
    margin-top: .35rem;
    font-size: .65rem;
    color: #888;
    word-break: break-all;
}

/* Screen header */
.print-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: .75rem 1.25rem;
    background: #f9f9f9;
    border-bottom: 1px solid #e5e5e5;
    margin-bottom: 1rem;
}
.print-header h1 { font-size: 1rem; font-weight: 700; }
.btn {
    padding: .45rem 1rem; border-radius: 6px; border: 1px solid #ccc;
    cursor: pointer; font-size: .875rem; background: #fff;
    text-decoration: none; color: #000;
}
.btn-primary { background: #82ab5b; color: #2b3d2c; border-color: #82ab5b; }

@media print {
    .print-header { display: none; }
    body { padding: 0; }
    .qr-card { border-color: #aaa; }
}
</style>
</head>
<body>

<div class="print-header">
    <h1><?= htmlspecialchars($assignment["title"]) ?> — <?= count($corrections) ?> QR code<?= count($corrections) > 1 ? "s" : "" ?></h1>
    <div style="display:flex;gap:.5rem">
        <button class="btn btn-primary" onclick="window.print()">🖨 Imprimer</button>
        <a href="/assignments/<?= htmlspecialchars($assignment["id"]) ?>" class="btn">← Retour</a>
    </div>
</div>

<div class="qr-grid">
<?php foreach ($corrections as $i => $c): ?>
    <?php $url = $baseUrl . "/s/" . rawurlencode($c["access_code"]); ?>
    <div class="qr-card">
        <canvas class="qr-canvas" id="qr-<?= $i ?>" data-url="<?= htmlspecialchars($url) ?>"></canvas>
        <div class="qr-student"><?= htmlspecialchars($c["student_name"]) ?></div>
        <div class="qr-assignment"><?= htmlspecialchars($assignment["title"]) ?></div>
        <div class="qr-code"><?= htmlspecialchars($c["access_code"]) ?></div>
        <div class="qr-url"><?= htmlspecialchars($baseUrl) ?>/s</div>
    </div>
<?php endforeach; ?>
</div>

<script>
document.querySelectorAll(".qr-canvas[data-url]").forEach(function(canvas) {
    QRCode.toCanvas(canvas, canvas.dataset.url, { width: 160, margin: 1 });
});
</script>
</body>
</html>
