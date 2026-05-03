<?php
$pageTitle = 'Modifier : ' . htmlspecialchars($assignment['title']) . ' — ' . APP_NAME;
$bodyClass = 'app-page';

// Use POST values on validation error, otherwise DB values
$postGlobalMode   = $_POST['global_evaluation_mode']   ?? $assignment['global_evaluation_mode']   ?? 'numerical';
$postCriteriaMode = $_POST['criteria_evaluation_mode'] ?? $assignment['criteria_evaluation_mode'] ?? 'none';
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<style>
/* Wizard */
.wizard-steps { display:flex; align-items:center; gap:0; margin-bottom:2rem; }
.wizard-step  { display:flex; align-items:center; gap:.5rem; flex:1; }
.wizard-step:last-child { flex:0; }
.step-num {
    width:2rem; height:2rem; border-radius:50%; display:flex; align-items:center; justify-content:center;
    font-size:.8rem; font-weight:700; flex-shrink:0;
    background:var(--bg-secondary); color:var(--text-muted); border:2px solid var(--border);
    transition:all .2s;
}
.step-label { font-size:.8rem; color:var(--text-muted); white-space:nowrap; transition:color .2s; }
.step-line  { flex:1; height:2px; background:var(--border); margin:0 .5rem; transition:background .2s; }
.wizard-step.active   .step-num   { background:var(--primary); color:#fff; border-color:var(--primary); }
.wizard-step.active   .step-label { color:var(--text); font-weight:600; }
.wizard-step.done     .step-num   { background:#10b981; color:#fff; border-color:#10b981; }
.wizard-step.done  +  .step-line  { background:#10b981; }

/* Step panels */
.wizard-panel { display:none; }
.wizard-panel.active { display:block; }

/* Eval mode cards */
.eval-cards { display:grid; grid-template-columns:repeat(3,1fr); gap:.75rem; }
.eval-card  {
    border:2px solid var(--border); border-radius:10px; padding:1rem .75rem;
    cursor:pointer; text-align:center; transition:all .15s; user-select:none;
}
.eval-card:hover { border-color:var(--primary); }
.eval-card input[type=radio] { display:none; }
.eval-card.selected { border-color:var(--primary); background:color-mix(in srgb, var(--primary) 8%, transparent); }
.eval-card .ec-icon { font-size:1.6rem; margin-bottom:.3rem; }
.eval-card .ec-title { font-size:.85rem; font-weight:700; }
.eval-card .ec-desc  { font-size:.72rem; color:var(--text-muted); margin-top:.15rem; }

/* Custom multi-select dropdown */
.ms-wrap   { position:relative; }
.ms-btn    {
    width:100%; display:flex; align-items:center; justify-content:space-between;
    padding:.48rem .75rem; border:1px solid var(--border); border-radius:6px;
    background:var(--bg); cursor:pointer; font-size:.9rem; color:var(--text);
    text-align:left;
}
.ms-btn:focus { outline:2px solid var(--primary); outline-offset:1px; }
.ms-dropdown {
    display:none; position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:200;
    background:var(--bg); border:1px solid var(--border); border-radius:8px;
    box-shadow:0 4px 16px rgba(0,0,0,.12); max-height:200px; overflow-y:auto; padding:.35rem 0;
}
.ms-dropdown.open { display:block; }
.ms-option {
    display:flex; align-items:center; gap:.6rem; padding:.45rem .85rem;
    cursor:pointer; font-size:.875rem;
}
.ms-option:hover { background:var(--bg-secondary); }
.ms-option input { flex-shrink:0; }
</style>

<div class="container page-content" style="max-width:660px">
    <div class="page-header">
        <h1>Modifier le devoir</h1>
        <a href="/assignments/<?= htmlspecialchars($assignment['id']) ?>" class="btn btn-secondary">← Retour</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <!-- Step indicator -->
    <div class="wizard-steps">
        <div class="wizard-step active" id="ws-1">
            <div class="step-num">1</div>
            <div class="step-label">Le devoir</div>
        </div>
        <div class="step-line" id="sl-1"></div>
        <div class="wizard-step" id="ws-2">
            <div class="step-num">2</div>
            <div class="step-label">Notation</div>
        </div>
        <div class="step-line" id="sl-2"></div>
        <div class="wizard-step" id="ws-3">
            <div class="step-num">3</div>
            <div class="step-label">Critères</div>
        </div>
    </div>

    <form method="POST" action="/assignments/<?= htmlspecialchars($assignment['id']) ?>/edit" id="assignment-form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

        <!-- ─── Step 1 — Infos ─── -->
        <div class="wizard-panel active card" id="panel-1">
            <div class="card-header"><span class="card-title">Informations générales</span></div>
            <div class="card-body">
                <div class="form-group">
                    <label for="title">Titre <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title" required maxlength="200"
                           placeholder="ex. : Dissertation sur Sartre"
                           value="<?= htmlspecialchars($_POST['title'] ?? $assignment['title']) ?>">
                </div>
                <div class="form-group">
                    <label for="description">Description <span class="optional">(facultatif)</span></label>
                    <textarea id="description" name="description" rows="2" maxlength="1000"
                              placeholder="Consignes, objectifs…"><?= htmlspecialchars($_POST['description'] ?? $assignment['description'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group" style="margin:0">
                        <label>Classes <span class="optional">(facultatif)</span></label>
                        <?php if (empty($groups)): ?>
                            <p class="text-muted text-sm" style="margin-top:.35rem">Aucune classe créée.</p>
                        <?php else: ?>
                            <div class="ms-wrap">
                                <button type="button" class="ms-btn" id="ms-toggle">
                                    <span id="ms-label"><?php
                                        $nb = count($selectedGroupIds);
                                        if ($nb === 0) echo 'Aucune classe';
                                        elseif ($nb === 1) {
                                            $match = array_values(array_filter($groups, fn($g) => $g['id'] === $selectedGroupIds[0]));
                                            echo htmlspecialchars($match[0]['name'] ?? '1 classe');
                                        } else echo "$nb classes";
                                    ?></span>
                                    <span style="font-size:.7rem;opacity:.5">▼</span>
                                </button>
                                <div class="ms-dropdown" id="ms-dropdown">
                                    <?php foreach ($groups as $g): ?>
                                        <label class="ms-option">
                                            <input type="checkbox" name="group_ids[]"
                                                   value="<?= htmlspecialchars($g['id']) ?>"
                                                   <?= in_array($g['id'], $selectedGroupIds, true) ? 'checked' : '' ?>>
                                            <?= htmlspecialchars($g['name']) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group" style="margin:0">
                        <label for="due_date">Date limite <span class="optional">(facultatif)</span></label>
                        <input type="date" id="due_date" name="due_date"
                               value="<?= htmlspecialchars($_POST['due_date'] ?? substr($assignment['due_date'] ?? '', 0, 10)) ?>">
                    </div>
                </div>
            </div>
            <div class="card-footer" style="justify-content:flex-end">
                <button type="button" class="btn btn-primary" id="next-1">Suivant →</button>
            </div>
        </div>

        <!-- ─── Step 2 — Notation ─── -->
        <div class="wizard-panel card" id="panel-2">
            <div class="card-header"><span class="card-title">Note globale du devoir</span></div>
            <div class="card-body">

                <div class="eval-cards" id="global-mode-cards">
                    <?php foreach ([
                        ['numerical',  '🔢', 'Numérique',   '15/20, 12.5/20…'],
                        ['competency', '🎯', 'Compétences', 'Non acquis → Dépassé'],
                        ['none',       '—',  'Aucune note', 'Critères uniquement'],
                    ] as [$val, $icon, $lbl, $desc]): ?>
                        <label class="eval-card <?= $postGlobalMode === $val ? 'selected' : '' ?>">
                            <input type="radio" name="global_evaluation_mode" value="<?= $val ?>"
                                   <?= $postGlobalMode === $val ? 'checked' : '' ?>>
                            <div class="ec-icon"><?= $icon ?></div>
                            <div class="ec-title"><?= $lbl ?></div>
                            <div class="ec-desc"><?= $desc ?></div>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div id="global-numerical-opts" class="form-row" style="margin-top:1.25rem;display:<?= $postGlobalMode === 'numerical' ? 'grid' : 'none' ?>;gap:1rem">
                    <div class="form-group" style="margin:0">
                        <label>Barème (ex. : 20)</label>
                        <input type="number" name="global_max_points" min="1" max="200"
                               value="<?= htmlspecialchars($_POST['global_max_points'] ?? $assignment['global_max_points'] ?? '20') ?>">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label>Coefficient <span class="optional">(défaut : 1)</span></label>
                        <input type="number" name="coefficient" min="0.5" max="20" step="0.5"
                               value="<?= htmlspecialchars($_POST['coefficient'] ?? $assignment['coefficient'] ?? '1') ?>">
                    </div>
                </div>
                <div id="global-competency-opts" style="margin-top:1.25rem;display:<?= $postGlobalMode === 'competency' ? 'block' : 'none' ?>">
                    <div class="form-group" style="max-width:180px;margin:0">
                        <label>Coefficient <span class="optional">(défaut : 1)</span></label>
                        <input type="number" name="coefficient" min="0.5" max="20" step="0.5"
                               value="<?= htmlspecialchars($_POST['coefficient'] ?? $assignment['coefficient'] ?? '1') ?>">
                    </div>
                </div>

                <?php if (!empty($assignment['id'])): ?>
                    <p class="text-muted text-sm" style="margin-top:1rem;padding:.6rem .75rem;background:var(--warning-light);border-radius:6px;color:var(--warning-dark)">
                        ⚠️ Modifier le mode de notation ne recalcule pas les corrections déjà publiées.
                    </p>
                <?php endif; ?>

                <hr style="border:0;border-top:1px solid var(--border);margin:1.5rem 0">
                <p style="font-size:.85rem;font-weight:700;margin-bottom:.75rem">Options élève</p>
                <label style="display:flex;align-items:center;gap:.5rem;font-size:.9rem;cursor:pointer">
                    <input type="checkbox" name="allow_feedback"
                           <?= (int)($assignment['allow_feedback'] ?? 1) ? 'checked' : '' ?>>
                    Réponse élève autorisée
                </label>
                <label style="display:flex;align-items:center;gap:.5rem;font-size:.9rem;cursor:pointer;margin-top:.5rem">
                    <input type="checkbox" name="allow_download"
                           <?= (int)($assignment['allow_download'] ?? 0) ? 'checked' : '' ?>>
                    Téléchargement audio autorisé
                </label>
            </div>
            <div class="card-footer" style="justify-content:space-between">
                <button type="button" class="btn btn-secondary" id="prev-2">← Précédent</button>
                <button type="button" class="btn btn-primary"   id="next-2">Suivant →</button>
            </div>
        </div>

        <!-- ─── Step 3 — Critères ─── -->
        <div class="wizard-panel card" id="panel-3">
            <div class="card-header"><span class="card-title">Critères d'évaluation</span></div>
            <div class="card-body">

                <div class="form-group">
                    <label style="margin-bottom:.6rem;display:block">Mode de notation des critères</label>
                    <div class="eval-cards" id="criteria-mode-cards">
                        <?php foreach ([
                            ['none',       '—',  'Aucun',       'Pas de critères'],
                            ['numerical',  '🔢', 'Numérique',   'Points par critère'],
                            ['competency', '🎯', 'Compétences', 'Niveau par critère'],
                        ] as [$val, $icon, $lbl, $desc]): ?>
                            <label class="eval-card <?= $postCriteriaMode === $val ? 'selected' : '' ?>">
                                <input type="radio" name="criteria_evaluation_mode" value="<?= $val ?>"
                                       <?= $postCriteriaMode === $val ? 'checked' : '' ?>>
                                <div class="ec-icon"><?= $icon ?></div>
                                <div class="ec-title"><?= $lbl ?></div>
                                <div class="ec-desc"><?= $desc ?></div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="criteria-none-msg" style="display:<?= $postCriteriaMode === 'none' ? 'block' : 'none' ?>;padding:.75rem;background:var(--bg-secondary);border-radius:8px;font-size:.875rem;color:var(--text-muted);margin-top:.75rem">
                    Aucun critère ne sera affiché pour ce devoir.
                </div>

                <div id="criteria-opts" style="display:<?= $postCriteriaMode !== 'none' ? 'block' : 'none' ?>;margin-top:1rem">
                    <div id="criteria-numerical-max" style="display:<?= $postCriteriaMode === 'numerical' ? 'block' : 'none' ?>;margin-bottom:1rem">
                        <div class="form-group" style="max-width:180px;margin:0">
                            <label>Barème par défaut par critère</label>
                            <input type="number" name="criteria_max_points" min="1" max="100"
                                   value="<?= htmlspecialchars($_POST['criteria_max_points'] ?? $assignment['criteria_max_points'] ?? '5') ?>">
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.75rem">
                        <p style="font-size:.85rem;font-weight:700;margin:0">Critères</p>
                        <button type="button" class="btn btn-secondary btn-sm" id="add-criterion">+ Critère</button>
                    </div>

                    <?php if (!empty($criteria)): ?>
                        <p class="text-muted text-sm" style="margin-bottom:.75rem">
                            Les critères déjà notés ne seront pas supprimés.
                        </p>
                    <?php endif; ?>

                    <div id="criteria-list">
                        <?php
                        // Use POST data on validation error, otherwise DB criteria
                        $criteriaRows = [];
                        if (!empty($_POST['criteria_name'])) {
                            foreach ($_POST['criteria_name'] as $idx => $cname) {
                                $criteriaRows[] = [
                                    'id'         => $_POST['criteria_id'][$idx]     ?? '',
                                    'name'       => $cname,
                                    'max_points' => $_POST['criteria_points'][$idx] ?? ($assignment['criteria_max_points'] ?? 5),
                                    'color'      => $_POST['criteria_color'][$idx]  ?? '#6366f1',
                                ];
                            }
                        } elseif (!empty($criteria)) {
                            foreach ($criteria as $cr) {
                                $criteriaRows[] = [
                                    'id'         => $cr['id'],
                                    'name'       => $cr['name'],
                                    'max_points' => $cr['max_points'],
                                    'color'      => $cr['color'] ?? '#6366f1',
                                ];
                            }
                        } else {
                            $criteriaRows[] = ['id' => '', 'name' => '', 'max_points' => $assignment['criteria_max_points'] ?? 5, 'color' => '#6366f1'];
                        }
                        foreach ($criteriaRows as $idx => $cr):
                        ?>
                        <div class="criterion-row" style="display:grid;grid-template-columns:1fr auto auto auto;gap:.5rem;align-items:end;margin-bottom:.6rem">
                            <input type="hidden" name="criteria_id[]" value="<?= htmlspecialchars($cr['id']) ?>">
                            <div class="form-group" style="margin:0">
                                <?php if ($idx === 0): ?><label style="font-size:.8rem">Nom</label><?php endif; ?>
                                <input type="text" name="criteria_name[]" maxlength="100"
                                       placeholder="ex. : Cohérence argumentative"
                                       value="<?= htmlspecialchars($cr['name']) ?>">
                            </div>
                            <div class="form-group criteria-pts-col" style="margin:0;width:70px;display:<?= $postCriteriaMode === 'numerical' ? 'block' : 'none' ?>">
                                <?php if ($idx === 0): ?><label style="font-size:.8rem">Pts</label><?php endif; ?>
                                <input type="number" name="criteria_points[]" min="1" max="100"
                                       value="<?= htmlspecialchars((string)$cr['max_points']) ?>" style="width:70px">
                            </div>
                            <div style="margin-top:<?= $idx === 0 ? '1.4rem' : '0' ?>">
                                <input type="color" name="criteria_color[]"
                                       value="<?= htmlspecialchars($cr['color']) ?>"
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
            <div class="card-footer" style="justify-content:space-between">
                <button type="button" class="btn btn-secondary" id="prev-3">← Précédent</button>
                <button type="submit" class="btn btn-primary">✓ Enregistrer les modifications</button>
            </div>
        </div>

    </form>
</div>

<?php
$extraScripts = <<<'JS'
<script>
(function () {
    // ── Wizard navigation ──────────────────────────────────────────
    var current = 1;
    function goTo(n) {
        var prev = current;
        document.getElementById('panel-' + prev).classList.remove('active');
        var ws = document.getElementById('ws-' + prev);
        ws.classList.remove('active');
        if (n > prev) ws.classList.add('done');
        else ws.classList.remove('done');
        if (n > 1) {
            var sl = document.getElementById('sl-' + (n - 1));
            if (sl && n > prev) sl.style.background = '#10b981';
            else if (sl && n < prev) sl.style.background = '';
        }
        current = n;
        document.getElementById('panel-' + n).classList.add('active');
        var wsN = document.getElementById('ws-' + n);
        wsN.classList.add('active');
        wsN.classList.remove('done');
        window.scrollTo({top: 0, behavior: 'smooth'});
    }
    document.getElementById('next-1').onclick = function () {
        if (!document.getElementById('title').value.trim()) {
            document.getElementById('title').focus(); return;
        }
        goTo(2);
    };
    document.getElementById('prev-2').onclick = function () { goTo(1); };
    document.getElementById('next-2').onclick = function () { goTo(3); };
    document.getElementById('prev-3').onclick = function () { goTo(2); };

    // ── Multi-select dropdown ──────────────────────────────────────
    var msBtn = document.getElementById('ms-toggle');
    var msDD  = document.getElementById('ms-dropdown');
    var msLbl = document.getElementById('ms-label');
    if (msBtn) {
        msBtn.onclick = function (e) { e.stopPropagation(); msDD.classList.toggle('open'); };
        document.addEventListener('click', function () { msDD.classList.remove('open'); });
        msDD.addEventListener('click', function (e) { e.stopPropagation(); });
        function updateLabel() {
            var checked = msDD.querySelectorAll('input:checked');
            if (!checked.length) { msLbl.textContent = 'Aucune classe'; }
            else if (checked.length === 1) { msLbl.textContent = checked[0].closest('label').textContent.trim(); }
            else { msLbl.textContent = checked.length + ' classes'; }
        }
        msDD.addEventListener('change', updateLabel);
    }

    // ── Eval mode cards ────────────────────────────────────────────
    function bindCards(containerId, onChange) {
        var c = document.getElementById(containerId);
        if (!c) return;
        c.querySelectorAll('.eval-card').forEach(function (card) {
            card.addEventListener('click', function () {
                c.querySelectorAll('.eval-card').forEach(function (x) { x.classList.remove('selected'); });
                card.classList.add('selected');
                var radio = card.querySelector('input[type=radio]');
                radio.checked = true;
                if (onChange) onChange(radio.value);
            });
        });
    }

    bindCards('global-mode-cards', function (val) {
        document.getElementById('global-numerical-opts').style.display  = val === 'numerical'  ? 'grid'  : 'none';
        document.getElementById('global-competency-opts').style.display = val === 'competency' ? 'block' : 'none';
    });

    bindCards('criteria-mode-cards', function (val) {
        document.getElementById('criteria-none-msg').style.display     = val === 'none'      ? 'block' : 'none';
        document.getElementById('criteria-opts').style.display         = val !== 'none'      ? 'block' : 'none';
        document.getElementById('criteria-numerical-max').style.display = val === 'numerical' ? 'block' : 'none';
        document.querySelectorAll('.criteria-pts-col').forEach(function (el) {
            el.style.display = val === 'numerical' ? 'block' : 'none';
        });
    });

    // ── Criteria rows ──────────────────────────────────────────────
    var list   = document.getElementById('criteria-list');
    var addBtn = document.getElementById('add-criterion');
    function getCriteriaMode() {
        var r = document.querySelector('[name=criteria_evaluation_mode]:checked');
        return r ? r.value : 'none';
    }
    function buildRow() {
        var mode = getCriteriaMode();
        var div  = document.createElement('div');
        div.className = 'criterion-row';
        div.style.cssText = 'display:grid;grid-template-columns:1fr auto auto auto;gap:.5rem;align-items:end;margin-bottom:.6rem';
        div.innerHTML =
            '<input type="hidden" name="criteria_id[]" value="">' +
            '<div class="form-group" style="margin:0">' +
              '<input type="text" name="criteria_name[]" maxlength="100" placeholder="ex. : Maîtrise syntaxique">' +
            '</div>' +
            '<div class="form-group criteria-pts-col" style="margin:0;width:70px;display:' + (mode === 'numerical' ? 'block' : 'none') + '">' +
              '<input type="number" name="criteria_points[]" min="1" max="100" value="5" style="width:70px">' +
            '</div>' +
            '<div><input type="color" name="criteria_color[]" value="#6366f1" title="Couleur" style="width:36px;height:34px;border:1px solid var(--border);border-radius:6px;cursor:pointer;padding:2px"></div>' +
            '<div><button type="button" class="btn btn-ghost btn-sm remove-criterion" title="Supprimer">\u2715</button></div>';
        return div;
    }
    if (addBtn) addBtn.onclick = function () { list.appendChild(buildRow()); };
    if (list) list.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-criterion')) {
            if (list.querySelectorAll('.criterion-row').length > 1)
                e.target.closest('.criterion-row').remove();
        }
    });
})();
</script>
JS;
?>
<?php require __DIR__ . '/../layout/foot.php'; ?>
