<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>QR Code — <?= htmlspecialchars($correction['student_name']) ?></h1>
        <a href="/corrections/<?= htmlspecialchars($correction['id']) ?>" class="btn btn-secondary">← Correction</a>
    </div>

    <div style="display:flex;gap:2rem;align-items:flex-start;flex-wrap:wrap">
        <div class="card" style="text-align:center;padding:2rem">
            <canvas id="qr-canvas" style="display:block;margin:0 auto"></canvas>
            <p class="text-muted text-sm" style="margin-top:1rem">
                <?= htmlspecialchars($correction['assignment_title']) ?><br>
                <strong><?= htmlspecialchars($correction['student_name']) ?></strong>
            </p>
            <p style="margin-top:.75rem;font-size:.875rem">
                Code d'accès : <strong style="font-size:1.2rem;letter-spacing:.1em"><?= htmlspecialchars($correction['access_code']) ?></strong>
            </p>
            <div style="margin-top:1.25rem;display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap">
                <a id="qr-download" download="qr-<?= htmlspecialchars($correction['access_code']) ?>.png"
                   class="btn btn-secondary btn-sm">⬇ Télécharger le QR</a>
                <a href="<?= htmlspecialchars($url) ?>" target="_blank"
                   class="btn btn-ghost btn-sm">Ouvrir la page élève ↗</a>
            </div>
        </div>

        <div class="card" style="max-width:320px;padding:1.5rem">
            <h3 style="font-size:1rem;font-weight:700;margin-bottom:.75rem">Comment utiliser ce QR code ?</h3>
            <ol style="padding-left:1.25rem;font-size:.875rem;line-height:1.8;color:var(--text-muted)">
                <li>Imprimez ce QR code sur la copie rendue à l'élève.</li>
                <li>L'élève scanne le code avec son téléphone.</li>
                <li>Il accède directement à la correction audio, la transcription et les notes.</li>
                <li>Alternativement, il saisit le code d'accès sur la page d'accueil.</li>
            </ol>
            <p class="text-xs text-muted" style="margin-top:1rem">
                URL : <a href="<?= htmlspecialchars($url) ?>" target="_blank" style="word-break:break-all"><?= htmlspecialchars($url) ?></a>
            </p>
        </div>
    </div>
</div>

<?php
$qrUrl = json_encode($url);
$extraScripts = '<script>
function _initQR() {
    QRCode.toCanvas(document.getElementById(\'qr-canvas\'), ' . $qrUrl . ', { width: 250, margin: 2 }, function (err) {
        if (err) return;
        var dl = document.getElementById(\'qr-download\');
        dl.href = document.getElementById(\'qr-canvas\').toDataURL(\'image/png\');
    });
}
</script>
<script src="/assets/js/qrcode.min.js" onload="_initQR()"></script>';
?>
<?php require __DIR__ . '/../layout/foot.php'; ?>
