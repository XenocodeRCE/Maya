<?php
/**
 * Bulletin results page.
 * Vars: $group, $results, $period, $fromDate, $toDate
 * Each $result: student_id, student_name, appreciation, saved_id, saved_text, error, correction_count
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
            <button onclick="window.print()" class="btn btn-secondary no-print">🖨 Imprimer</button>
            <a href="/bulletins/<?= htmlspecialchars($group['id']) ?>?period=<?= urlencode($period) ?>&from=<?= urlencode($fromDate) ?>&to=<?= urlencode($toDate) ?>" class="btn btn-ghost no-print">← Retour</a>
        </div>
    </div>

    <div class="alert alert-info no-print" style="margin-bottom:1.5rem">
        Ces appréciations ont été générées par IA à partir des synthèses de correction.
        <strong>Relisez et adaptez</strong> chaque appréciation avant de la remettre à l'élève.
    </div>

    <!-- Bulk save form -->
    <?php $hasAny = !empty(array_filter($results, fn($r) => $r['appreciation'] !== null)); ?>
    <?php if ($hasAny): ?>
    <form method="POST" action="/bulletins/<?= htmlspecialchars($group['id']) ?>/save" id="save-all-form" class="no-print">
        <input type="hidden" name="_csrf"   value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
        <input type="hidden" name="period"  value="<?= htmlspecialchars($period) ?>">
        <input type="hidden" name="from"    value="<?= htmlspecialchars($fromDate) ?>">
        <input type="hidden" name="to"      value="<?= htmlspecialchars($toDate) ?>">
    <?php endif; ?>

    <?php foreach ($results as $r): ?>
        <div class="card bulletin-card" style="margin-bottom:1.25rem" id="bulletin-<?= htmlspecialchars($r['student_id']) ?>">
            <div class="card-header">
                <span class="card-title"><?= htmlspecialchars($r['student_name']) ?></span>
                <div class="flex gap-2" style="align-items:center">
                    <?php if ($r['saved_id']): ?>
                        <span class="badge badge-green" title="Déjà sauvegardé">✅ Sauvegardé</span>
                    <?php endif; ?>
                    <?php if ($r['error']): ?>
                        <span class="badge badge-red">Erreur</span>
                    <?php elseif ($r['appreciation']): ?>
                        <span class="badge badge-blue"><?= (int)($r['correction_count'] ?? 0) ?> correction(s)</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <?php if ($r['error']): ?>
                    <p class="text-muted text-sm"><?= htmlspecialchars($r['error']) ?></p>
                    <?php if ($r['saved_text']): ?>
                        <p class="text-xs text-muted" style="margin-top:.5rem">Appréciation sauvegardée :</p>
                        <p style="font-size:.9rem;line-height:1.7;border-left:3px solid var(--border);padding-left:.75rem;margin:.25rem 0 0">
                            <?= nl2br(htmlspecialchars($r['saved_text'])) ?>
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <textarea class="bulletin-text"
                              name="appreciation[<?= htmlspecialchars($r['student_id']) ?>]"
                              form="save-all-form"
                              style="width:100%;border:1px solid var(--border);border-radius:6px;padding:.6rem .75rem;font-size:.9rem;font-family:inherit;line-height:1.7;resize:vertical"
                              rows="4"><?= htmlspecialchars($r['appreciation']) ?></textarea>
                    <div style="margin-top:.5rem;display:flex;gap:.5rem;justify-content:flex-end" class="no-print">
                        <button type="button" class="btn btn-ghost btn-sm copy-btn"
                                data-target="bulletin-<?= htmlspecialchars($r['student_id']) ?>">
                            📋 Copier
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($hasAny): ?>
        <div style="display:flex;justify-content:flex-end;margin-top:1rem" class="no-print">
            <button type="submit" form="save-all-form" class="btn btn-primary">
                💾 Sauvegarder tous les bulletins
            </button>
        </div>
    </form>
    <?php endif; ?>

</div>

<style>
@media print {
    .no-print, .navbar, .page-header .btn, .copy-btn, .alert { display: none !important; }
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

