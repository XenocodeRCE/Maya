<?php
$pageTitle = htmlspecialchars($group['name']) . ' — ' . APP_NAME;
$bodyClass = 'app-page';
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <!-- ── Hero header ──────────────────────────────────────────────────── -->
    <div class="card" style="margin-bottom:1.5rem;overflow:hidden">
        <div style="background:var(--primary);padding:1.5rem 1.75rem;position:relative;overflow:hidden">
            <div style="position:absolute;inset:0;background-image:url('https://www.transparenttextures.com/patterns/cartographer.png');opacity:.15;pointer-events:none"></div>
            <div style="display:flex;align-items:center;gap:1.25rem;position:relative;flex-wrap:wrap">
                <div style="flex:1;min-width:160px">
                    <div style="display:flex;align-items:center;gap:.65rem;flex-wrap:wrap;margin-bottom:.3rem">
                        <h1 style="font-size:1.45rem;font-weight:900;color:#fff;margin:0">
                            <?= htmlspecialchars($group['name']) ?>
                        </h1>
                        <?php if ($group['level']): ?>
                            <span style="background:rgba(255,255,255,.18);color:#fff;padding:.15rem .65rem;border-radius:99px;font-size:.78rem;font-weight:600;border:1px solid rgba(255,255,255,.25)">
                                <?= htmlspecialchars($group['level']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <span style="color:rgba(255,255,255,.65);font-size:.85rem">
                        <?= htmlspecialchars($group['school_year']) ?> ·
                        <?= count($students) ?> élève(s) · <?= count($assignments) ?> devoir(s)
                    </span>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;flex-shrink:0">
                    <a href="/assignments/create?group_id=<?= htmlspecialchars($group['id']) ?>"
                       class="btn btn-sm" style="background:var(--primary-cta);color:var(--primary-cta-text);border-color:var(--primary-cta)">
                        + Devoir
                    </a>
                    <a href="/progress/groups/<?= htmlspecialchars($group['id']) ?>"
                       class="btn btn-sm" style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3)">
                        📊 Suivi
                    </a>
                    <a href="/bulletins/<?= htmlspecialchars($group['id']) ?>"
                       class="btn btn-sm" style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3)">
                        📄 Bulletins
                    </a>
                    <form method="POST" action="/groups/<?= htmlspecialchars($group['id']) ?>/archive"
                          onsubmit="return confirm('Archiver cette classe ?')">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-sm"
                                style="background:rgba(255,255,255,.08);color:rgba(255,255,255,.65);border-color:rgba(255,255,255,.2)">
                            Archiver
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <div class="layout-two-col">

        <!-- ── Students ─────────────────────────────────────────────────── -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Élèves</span>
                <span class="badge badge-gray"><?= count($students) ?></span>
            </div>

            <?php if (empty($students)): ?>
                <div class="empty-state" style="padding:1.75rem">
                    <div class="empty-state-icon" style="font-size:1.8rem">👤</div>
                    <p class="text-muted">Aucun élève dans cette classe.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s): ?>
                                <tr>
                                    <td style="font-weight:600"><?= htmlspecialchars($s['display_name']) ?></td>
                                    <td style="text-align:right;white-space:nowrap">
                                        <a href="/progress/students/<?= htmlspecialchars($s['id']) ?>"
                                           class="btn btn-ghost btn-sm" title="Voir le suivi">📊</a>
                                        <form method="POST"
                                              action="/groups/<?= htmlspecialchars($group['id']) ?>/students/<?= htmlspecialchars($s['id']) ?>/remove"
                                              onsubmit="return confirm('Retirer <?= htmlspecialchars(addslashes($s['display_name'])) ?> de la classe ?')"
                                              style="display:inline">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="btn btn-ghost btn-sm" title="Retirer"
                                                    style="color:var(--danger)">✕</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Add students -->
            <div class="card-footer" style="flex-direction:column;align-items:stretch;gap:.75rem;padding:1rem 1.25rem">
                <!-- Bulk import -->
                <form method="POST" action="/groups/<?= htmlspecialchars($group['id']) ?>/students/bulk">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <label style="font-size:.8rem;font-weight:600;color:var(--text-muted);display:block;margin-bottom:.35rem">
                        Ajouter des élèves (un nom par ligne)
                    </label>
                    <textarea name="names" rows="3" maxlength="10000"
                              placeholder="DUPONT Marie&#10;MARTIN Jules&#10;BERNARD Léa"
                              style="width:100%;padding:.45rem .65rem;border:2px solid var(--border);border-radius:var(--radius);font-size:.875rem;font-family:inherit;resize:vertical;color:var(--text);background:var(--surface)"></textarea>
                    <button type="submit" class="btn btn-primary btn-sm" style="margin-top:.4rem;width:100%">
                        + Ajouter les élèves
                    </button>
                </form>

                <?php if (!empty($availableStudents)): ?>
                    <details style="font-size:.875rem">
                        <summary style="cursor:pointer;color:var(--text-muted);font-weight:600;padding:.2rem 0">
                            Rattacher un élève existant
                        </summary>
                        <form method="POST" action="/groups/<?= htmlspecialchars($group['id']) ?>/students"
                              class="flex gap-2" style="margin-top:.5rem">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                            <input type="hidden" name="mode" value="existing">
                            <select name="student_id"
                                    style="flex:1;padding:.45rem .65rem;border:2px solid var(--border);border-radius:var(--radius);font-size:.875rem;background:var(--surface);color:var(--text)">
                                <?php foreach ($availableStudents as $av): ?>
                                    <option value="<?= htmlspecialchars($av['id']) ?>">
                                        <?= htmlspecialchars($av['display_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-secondary btn-sm">Rattacher</button>
                        </form>
                    </details>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Assignments ───────────────────────────────────────────────── -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Devoirs</span>
                <div style="display:flex;align-items:center;gap:.5rem">
                    <span class="badge badge-gray"><?= count($assignments) ?></span>
                    <a href="/assignments/create?group_id=<?= htmlspecialchars($group['id']) ?>"
                       class="btn btn-primary btn-sm">+ Devoir</a>
                </div>
            </div>

            <?php if (empty($assignments)): ?>
                <div class="empty-state" style="padding:1.75rem">
                    <div class="empty-state-icon" style="font-size:1.8rem">📝</div>
                    <p class="text-muted">Aucun devoir pour cette classe.</p>
                    <a href="/assignments/create?group_id=<?= htmlspecialchars($group['id']) ?>"
                       class="btn btn-primary btn-sm" style="margin-top:.5rem">Créer un devoir</a>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Devoir</th>
                                <th>Corrections</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $a): ?>
                                <tr>
                                    <td style="font-weight:600">
                                        <a href="/assignments/<?= htmlspecialchars($a['id']) ?>">
                                            <?= htmlspecialchars($a['title']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= (int)$a['correction_count'] > 0 ? 'green' : 'gray' ?>">
                                            <?= (int)$a['correction_count'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="/assignments/<?= htmlspecialchars($a['id']) ?>"
                                           class="btn btn-secondary btn-sm">Ouvrir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
