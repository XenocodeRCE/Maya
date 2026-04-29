<?php $pageTitle = 'Nouveau devoir — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>Nouveau devoir</h1>
        <a href="/assignments" class="btn btn-secondary">← Retour</a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/assignments" class="form" id="assignment-form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

        <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start">

            <!-- Left column -->
            <div>
                <div class="card">
                    <div class="card-header"><span class="card-title">Informations générales</span></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="title">Titre du devoir <span class="text-danger">*</span></label>
                            <input type="text" id="title" name="title" required maxlength="200"
                                   placeholder="ex. : Dissertation sur Sartre"
                                   value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="description">Description <span class="optional">(facultatif)</span></label>
                            <textarea id="description" name="description" rows="2" maxlength="1000"
                                      placeholder="Consignes, objectifs…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="group_id">Classe</label>
                                <select id="group_id" name="group_id">
                                    <option value="">— aucune —</option>
                                    <?php foreach ($groups as $g): ?>
                                        <option value="<?= htmlspecialchars($g['id']) ?>"
                                            <?= (($_POST['group_id'] ?? $_GET['group_id'] ?? '') === $g['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($g['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="due_date">Date limite <span class="optional">(facultatif)</span></label>
                                <input type="date" id="due_date" name="due_date"
                                       value="<?= htmlspecialchars($_POST['due_date'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Criteria -->
                <div class="card" style="margin-top:1.25rem">
                    <div class="card-header">
                        <span class="card-title">Critères d'évaluation</span>
                        <button type="button" class="btn btn-secondary btn-sm" id="add-criterion">+ Critère</button>
                    </div>
                    <div class="card-body" id="criteria-list">
                        <?php
                        $criteriaNames = $_POST['criteria_name'] ?? [''];
                        foreach ($criteriaNames as $idx => $cname):
                        ?>
                            <div class="criterion-row" style="display:grid;grid-template-columns:1fr auto auto auto;gap:.5rem;align-items:end;margin-bottom:.75rem">
                                <div class="form-group" style="margin:0">
                                    <label class="<?= $idx > 0 ? 'sr-only' : '' ?>">Nom du critère</label>
                                    <input type="text" name="criteria_name[]" maxlength="100"
                                           placeholder="ex. : Cohérence argumentative"
                                           value="<?= htmlspecialchars($cname) ?>">
                                </div>
                                <div class="form-group" style="margin:0;width:70px">
                                    <?php if ($idx === 0): ?><label>Points</label><?php endif; ?>
                                    <input type="number" name="criteria_points[]" min="1" max="100"
                                           value="<?= htmlspecialchars($_POST['criteria_points'][$idx] ?? '5') ?>"
                                           style="width:70px">
                                </div>
                                <div style="margin-top:<?= $idx === 0 ? '1.4rem' : '0' ?>">
                                    <input type="color" name="criteria_color[]"
                                           value="<?= htmlspecialchars($_POST['criteria_color'][$idx] ?? '#6366f1') ?>"
                                           title="Couleur" style="width:36px;height:34px;border:1px solid var(--border);border-radius:6px;cursor:pointer;padding:2px">
                                </div>
                                <div style="margin-top:<?= $idx === 0 ? '1.4rem' : '0' ?>">
                                    <button type="button" class="btn btn-ghost btn-sm remove-criterion"
                                            title="Supprimer" <?= $idx === 0 ? 'style="visibility:hidden"' : '' ?>>✕</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right column — Evaluation settings -->
            <div class="card">
                <div class="card-header"><span class="card-title">Paramètres d'évaluation</span></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Note globale</label>
                        <select name="global_evaluation_mode">
                            <option value="numerical" <?= ($_POST['global_evaluation_mode'] ?? 'numerical') === 'numerical' ? 'selected' : '' ?>>Numérique</option>
                            <option value="competency" <?= ($_POST['global_evaluation_mode'] ?? '') === 'competency' ? 'selected' : '' ?>>Compétences</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Barème global (ex. : 20)</label>
                        <input type="number" name="global_max_points" min="1" max="200"
                               value="<?= htmlspecialchars($_POST['global_max_points'] ?? '20') ?>">
                    </div>
                    <div class="form-group">
                        <label>Mode critères</label>
                        <select name="criteria_evaluation_mode">
                            <option value="numerical" <?= ($_POST['criteria_evaluation_mode'] ?? 'numerical') === 'numerical' ? 'selected' : '' ?>>Numérique</option>
                            <option value="competency" <?= ($_POST['criteria_evaluation_mode'] ?? '') === 'competency' ? 'selected' : '' ?>>Compétences</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Barème par critère</label>
                        <input type="number" name="criteria_max_points" min="1" max="100"
                               value="<?= htmlspecialchars($_POST['criteria_max_points'] ?? '5') ?>">
                    </div>
                    <hr style="border:0;border-top:1px solid var(--border);margin:.75rem 0">
                    <label style="display:flex;align-items:center;gap:.5rem;font-size:.9rem;cursor:pointer">
                        <input type="checkbox" name="allow_feedback"
                               <?= isset($_POST['allow_feedback']) || !isset($_POST['title']) ? 'checked' : '' ?>>
                        Réponse élève autorisée
                    </label>
                    <label style="display:flex;align-items:center;gap:.5rem;font-size:.9rem;cursor:pointer;margin-top:.5rem">
                        <input type="checkbox" name="allow_download"
                               <?= isset($_POST['allow_download']) ? 'checked' : '' ?>>
                        Téléchargement audio autorisé
                    </label>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Créer le devoir</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const list = document.getElementById('criteria-list');
    const addBtn = document.getElementById('add-criterion');

    function buildRow(idx) {
        const div = document.createElement('div');
        div.className = 'criterion-row';
        div.style.cssText = 'display:grid;grid-template-columns:1fr auto auto auto;gap:.5rem;align-items:end;margin-bottom:.75rem';
        div.innerHTML = `
            <div class="form-group" style="margin:0">
                <input type="text" name="criteria_name[]" maxlength="100" placeholder="ex. : Maîtrise syntaxique">
            </div>
            <div class="form-group" style="margin:0;width:70px">
                <input type="number" name="criteria_points[]" min="1" max="100" value="5" style="width:70px">
            </div>
            <div>
                <input type="color" name="criteria_color[]" value="#6366f1"
                       title="Couleur" style="width:36px;height:34px;border:1px solid var(--border);border-radius:6px;cursor:pointer;padding:2px">
            </div>
            <div>
                <button type="button" class="btn btn-ghost btn-sm remove-criterion" title="Supprimer">✕</button>
            </div>`;
        return div;
    }

    addBtn.addEventListener('click', () => {
        list.appendChild(buildRow(list.children.length));
    });

    list.addEventListener('click', e => {
        if (e.target.classList.contains('remove-criterion')) {
            e.target.closest('.criterion-row').remove();
        }
    });
})();
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
