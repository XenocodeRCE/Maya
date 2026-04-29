<?php
/**
 * Bulletin results page.
 * Vars: $group, $results, $period, $fromDate, $toDate
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <div class="page-header">
        <div>
            <h1>📄 Bulletins — <?= htmlspecialchars($period) ?></h1>
            <p class="text-muted text-sm">
                <?= htmlspecialchars($group['name']) ?> ·
                <?= htmlspecialchars($fromDate) ?> → <?= htmlspecialchars($toDate) ?>
            </p>
        </div>
        <div class="flex gap-2">
            <button onclick="window.print()" class="btn btn-secondary">🖨 Imprimer</button>
            <a href="/bulletins/<?= htmlspecialchars($group['id']) ?>" class="btn btn-ghost">← Retour</a>
        </div>
    </div>

    <div class="alert alert-info" style="margin-bottom:1.5rem">
        Ces appréciations ont été générées par IA à partir des synthèses de correction.
        <strong>Relisez et adaptez</strong> chaque appréciation avant de la remettre à l'élève.
    </div>

    <?php foreach ($results as $r): ?>
        <div class="card bulletin-card" style="margin-bottom:1.25rem" id="bulletin-<?= htmlspecialchars($r['student_id']) ?>">
            <div class="card-header">
                <span class="card-title"><?= htmlspecialchars($r['student_name']) ?></span>
                <?php if ($r['error']): ?>
                    <span class="badge badge-red">Erreur</span>
                <?php elseif ($r['appreciation']): ?>
                    <span class="badge badge-green"><?= (int)($r['correction_count'] ?? 0) ?> correction(s)</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($r['error']): ?>
                    <p class="text-muted text-sm"><?= htmlspecialchars($r['error']) ?></p>
                <?php else: ?>
                    <textarea class="bulletin-text"
                              style="width:100%;border:1px solid var(--border);border-radius:6px;padding:.6rem .75rem;font-size:.9rem;font-family:inherit;line-height:1.7;resize:vertical"
                              rows="4"><?= htmlspecialchars($r['appreciation']) ?></textarea>
                    <div style="margin-top:.5rem;display:flex;gap:.5rem;justify-content:flex-end">
                        <button type="button" class="btn btn-ghost btn-sm copy-btn"
                                data-target="bulletin-<?= htmlspecialchars($r['student_id']) ?>">
                            📋 Copier
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

</div>

<style>
@media print {
    .navbar, .page-header .btn, .copy-btn, .alert { display: none !important; }
    .bulletin-card { page-break-inside: avoid; break-inside: avoid; border: 1px solid #ccc; }
    .bulletin-text { border: none !important; resize: none !important; }
    body { font-size: 12pt; }
}
</style>

<script>
document.querySelectorAll('.copy-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const card = document.getElementById(this.dataset.target);
        const text = card?.querySelector('.bulletin-text')?.value ?? '';
        navigator.clipboard.writeText(text).then(() => {
            this.textContent = '✅ Copié !';
            setTimeout(() => { this.textContent = '📋 Copier'; }, 2000);
        });
    });
});
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
