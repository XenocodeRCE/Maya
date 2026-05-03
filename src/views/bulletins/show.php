<?php
/**
 * Bulletin generation form.
 * Vars: $group, $students, $studentsWithData, $fromDate, $toDate, $period, $savedBulletins, $customPrompt, $flash
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom:1rem">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <div class="page-header">
        <div>
            <h1>📄 Bulletins</h1>
            <p class="text-muted text-sm"><?= htmlspecialchars($group['name']) ?></p>
        </div>
        <div class="flex gap-2">
            <button type="button" class="btn btn-ghost btn-sm" id="btn-options" title="Options de génération">⚙️ Options</button>
            <a href="/progress/groups/<?= htmlspecialchars($group['id']) ?>" class="btn btn-secondary">← Suivi classe</a>
        </div>
    </div>

    <div class="layout-sidebar">

        <!-- Config form -->
        <div class="card">
            <div class="card-header"><span class="card-title">Paramètres</span></div>
            <div class="card-body">
                <form method="POST" action="/bulletins/<?= htmlspecialchars($group['id']) ?>/generate">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <?php if (!empty($customPrompt)): ?>
                        <input type="hidden" name="custom_prompt" value="<?= htmlspecialchars($customPrompt) ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label">Libellé de la période</label>
                        <input type="text" name="period" class="form-input"
                               value="<?= htmlspecialchars($period) ?>"
                               placeholder="ex : Trimestre 1, Semestre 2…" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date de début</label>
                        <input type="date" name="from" class="form-input"
                               value="<?= htmlspecialchars($fromDate) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date de fin</label>
                        <input type="date" name="to" class="form-input"
                               value="<?= htmlspecialchars($toDate) ?>" required>
                    </div>

                    <div class="alert alert-info" style="font-size:.875rem">
                        <?= count($studentsWithData) ?> élève(s) ont des synthèses IA sur cette période.
                        La génération peut prendre quelques secondes.
                    </div>

                    <button type="submit" class="btn btn-primary btn-block"
                            <?= count($studentsWithData) === 0 ? 'disabled' : '' ?>>
                        ✨ Générer les appréciations
                    </button>
                </form>

                <!-- Period shortcuts -->
                <div style="margin-top:1rem;border-top:1px solid var(--border);padding-top:1rem">
                    <p class="text-xs text-muted" style="margin-bottom:.5rem">Raccourcis :</p>
                    <?php
                    $year = (int)date('Y');
                    $m    = (int)date('n');
                    $sy   = $m >= 9 ? $year : $year - 1;
                    $shortcuts = [
                        'Trimestre 1' => [$sy . '-09-01', $sy . '-12-20'],
                        'Trimestre 2' => [($sy + 1) . '-01-01', ($sy + 1) . '-04-10'],
                        'Trimestre 3' => [($sy + 1) . '-04-11', ($sy + 1) . '-06-30'],
                        'Année entière' => [$sy . '-09-01', ($sy + 1) . '-06-30'],
                    ];
                    foreach ($shortcuts as $label => [$from, $to]):
                    ?>
                        <button type="button" class="btn btn-ghost btn-sm"
                                style="margin:.2rem"
                                onclick="
                                    document.querySelector('[name=period]').value = '<?= addslashes($label) ?>';
                                    document.querySelector('[name=from]').value   = '<?= $from ?>';
                                    document.querySelector('[name=to]').value     = '<?= $to ?>';
                                ">
                            <?= htmlspecialchars($label) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Student list preview -->
        <div class="card">
            <div class="card-header"><span class="card-title">Élèves concernés</span></div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Élève</th>
                        <th>Synthèses disponibles</th>
                        <th>Dernière correction</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['display_name']) ?></td>
                        <td>
                            <?php if (count($s['syntheses']) > 0): ?>
                                <span class="badge badge-green"><?= count($s['syntheses']) ?> synthèse(s)</span>
                            <?php else: ?>
                                <span class="badge badge-gray">Aucune</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted text-sm">
                            <?php $last = end($s['syntheses']); ?>
                            <?= $last ? htmlspecialchars(substr($last['published_at'], 0, 10)) : '—' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ===== Saved bulletins section ===== -->
    <?php if (!empty($savedBulletins)): ?>
    <div style="margin-top:2rem">
        <h2 style="font-size:1.1rem;margin-bottom:1rem">
            💾 Bulletins sauvegardés — <?= htmlspecialchars($period) ?>
        </h2>
        <?php foreach ($savedBulletins as $b): ?>
        <div class="card" style="margin-bottom:1rem">
            <div class="card-header">
                <span class="card-title"><?= htmlspecialchars($b['student_name']) ?></span>
                <span class="badge badge-green">Sauvegardé</span>
            </div>
            <div class="card-body">
                <form method="POST" action="/bulletins/<?= htmlspecialchars($group['id']) ?>/bulletin/<?= htmlspecialchars($b['id']) ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <textarea name="appreciation"
                              rows="4"
                              style="width:100%;border:1px solid var(--border);border-radius:6px;padding:.6rem .75rem;font-size:.9rem;font-family:inherit;line-height:1.7;resize:vertical"
                    ><?= htmlspecialchars($b['appreciation']) ?></textarea>
                    <div style="margin-top:.5rem;display:flex;gap:.5rem;justify-content:flex-end;align-items:center">
                        <span class="text-xs text-muted">Modifié : <?= htmlspecialchars(substr($b['updated_at'], 0, 10)) ?></span>
                        <button type="submit" class="btn btn-primary btn-sm">💾 Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<!-- ===== Options modal ===== -->
<div id="modal-options" class="modal-backdrop" style="display:none" aria-modal="true" role="dialog">
    <div class="modal" style="max-width:560px">
        <div class="modal-header">
            <h3 class="modal-title">⚙️ Options de génération</h3>
            <button type="button" class="modal-close" id="btn-close-options" aria-label="Fermer">×</button>
        </div>
        <form method="POST" action="/bulletins/<?= htmlspecialchars($group['id']) ?>/prompt">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
            <input type="hidden" name="period" value="<?= htmlspecialchars($period) ?>">
            <input type="hidden" name="from"   value="<?= htmlspecialchars($fromDate) ?>">
            <input type="hidden" name="to"     value="<?= htmlspecialchars($toDate) ?>">
            <div class="modal-body">
                <p class="text-sm text-muted" style="margin-bottom:.75rem">
                    Personnalisez le prompt envoyé à l'IA. Utilisez les variables
                    <code>{student}</code>, <code>{period}</code>, <code>{syntheses}</code>
                    pour insérer les données de l'élève.
                </p>
                <?php
                $defaultPrompt = \Maya\Services\AIService::DEFAULT_BULLETIN_PROMPT;
                $promptValue   = $customPrompt ?? $defaultPrompt;
                ?>
                <textarea name="bulletin_prompt" rows="10"
                          style="width:100%;border:1px solid var(--border);border-radius:6px;padding:.6rem .75rem;font-size:.875rem;font-family:monospace;line-height:1.6;resize:vertical"
                          id="prompt-textarea"
                ><?= htmlspecialchars($promptValue) ?></textarea>
                <p class="text-xs text-muted" style="margin-top:.4rem">
                    Variables disponibles : <code>{student}</code>, <code>{period}</code>, <code>{syntheses}</code>.
                    Cliquez sur "Réinitialiser" pour revenir au prompt par défaut.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" id="btn-reset-prompt">Réinitialiser</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const modal   = document.getElementById('modal-options');
    const btnOpen = document.getElementById('btn-options');
    const btnClose= document.getElementById('btn-close-options');
    const btnReset= document.getElementById('btn-reset-prompt');
    const ta      = document.getElementById('prompt-textarea');

    const defaultPrompt = <?= json_encode($defaultPrompt) ?>;

    btnOpen.addEventListener('click', () => { modal.style.display = 'flex'; });
    btnClose.addEventListener('click', () => { modal.style.display = 'none'; });
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });
    btnReset.addEventListener('click', () => { ta.value = defaultPrompt; });
})();
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>

