<?php
/**
 * Bulletin generation form.
 * Vars: $group, $students, $studentsWithData, $fromDate, $toDate, $period
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <div class="page-header">
        <div>
            <h1>📄 Génération des bulletins</h1>
            <p class="text-muted text-sm"><?= htmlspecialchars($group['name']) ?></p>
        </div>
        <a href="/progress/groups/<?= htmlspecialchars($group['id']) ?>" class="btn btn-secondary">← Suivi classe</a>
    </div>

    <div style="display:grid;grid-template-columns:340px 1fr;gap:1.5rem;align-items:start">

        <!-- Config form -->
        <div class="card">
            <div class="card-header"><span class="card-title">Paramètres</span></div>
            <div class="card-body">
                <form method="POST" action="/bulletins/<?= htmlspecialchars($group['id']) ?>/generate">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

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
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
