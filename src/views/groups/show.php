<?php
$pageTitle = htmlspecialchars($group['name']) . ' — ' . APP_NAME;
$bodyClass = 'app-page';
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <div>
            <h1><?= htmlspecialchars($group['name']) ?></h1>
            <span class="text-muted text-sm"><?= htmlspecialchars($group['school_year']) ?>
                <?php if ($group['level']): ?>
                    · <span class="badge badge-blue"><?= htmlspecialchars($group['level']) ?></span>
                <?php endif; ?>
            </span>
        </div>
        <div class="flex gap-2">
            <a href="/assignments/create?group_id=<?= htmlspecialchars($group['id']) ?>"
               class="btn btn-primary btn-sm">+ Devoir</a>
            <a href="/progress/groups/<?= htmlspecialchars($group['id']) ?>"
               class="btn btn-secondary btn-sm">📊 Suivi</a>
            <a href="/bulletins/<?= htmlspecialchars($group['id']) ?>"
               class="btn btn-secondary btn-sm">📄 Bulletins</a>
            <form method="POST" action="/groups/<?= htmlspecialchars($group['id']) ?>/archive"
                  onsubmit="return confirm('Archiver cette classe ?')">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="btn btn-ghost btn-sm">Archiver</button>
            </form>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start">

        <!-- Students -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Élèves (<?= count($students) ?>)</span>
            </div>
            <div class="card-body" style="padding:0">
                <?php if (empty($students)): ?>
                    <div class="empty-state" style="padding:1.5rem">
                        <p class="text-muted">Aucun élève dans cette classe.</p>
                    </div>
                <?php else: ?>
                    <ul style="list-style:none;padding:0">
                        <?php foreach ($students as $s): ?>
                            <li style="display:flex;align-items:center;justify-content:space-between;padding:.6rem 1.25rem;border-bottom:1px solid var(--border)">
                                <span><?= htmlspecialchars($s['display_name']) ?></span>
                                <div class="flex gap-1">
                                    <a href="/progress/students/<?= htmlspecialchars($s['id']) ?>"
                                       class="btn btn-ghost btn-sm" title="Suivi">📊</a>
                                    <form method="POST"
                                          action="/groups/<?= htmlspecialchars($group['id']) ?>/students/<?= htmlspecialchars($s['id']) ?>/remove"
                                          onsubmit="return confirm('Retirer cet élève de la classe ?')">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="btn btn-ghost btn-sm" title="Retirer">✕</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Add students -->
            <div class="card-footer" style="flex-direction:column;align-items:stretch;gap:0.75rem">

                <!-- Bulk import (textarea) -->
                <form method="POST" action="/groups/<?= htmlspecialchars($group['id']) ?>/students/bulk">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <label style="font-size:.8rem;font-weight:600;color:var(--text-muted);display:block;margin-bottom:.3rem">
                        Ajouter des élèves (un nom par ligne)
                    </label>
                    <textarea name="names" rows="4" maxlength="10000"
                              placeholder="DUPONT Marie&#10;MARTIN Jules&#10;BERNARD Léa"
                              style="width:100%;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem;font-family:inherit;resize:vertical"></textarea>
                    <button type="submit" class="btn btn-primary btn-sm" style="margin-top:.4rem;width:100%">
                        + Ajouter les élèves
                    </button>
                </form>

                <?php if (!empty($availableStudents)): ?>
                    <!-- Rattacher un élève déjà existant -->
                    <details style="font-size:.875rem">
                        <summary style="cursor:pointer;color:var(--text-muted)">Rattacher un élève existant</summary>
                        <form method="POST" action="/groups/<?= htmlspecialchars($group['id']) ?>/students" class="flex gap-2" style="margin-top:.5rem">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                            <input type="hidden" name="mode" value="existing">
                            <select name="student_id" style="flex:1;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem">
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

        <!-- Assignments -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Devoirs (<?= count($assignments) ?>)</span>
                <a href="/assignments/create?group_id=<?= htmlspecialchars($group['id']) ?>"
                   class="btn btn-secondary btn-sm">+ Devoir</a>
            </div>
            <div class="card-body" style="padding:0">
                <?php if (empty($assignments)): ?>
                    <div class="empty-state" style="padding:1.5rem">
                        <p class="text-muted">Aucun devoir pour cette classe.</p>
                    </div>
                <?php else: ?>
                    <ul style="list-style:none;padding:0">
                        <?php foreach ($assignments as $a): ?>
                            <li style="display:flex;align-items:center;justify-content:space-between;padding:.6rem 1.25rem;border-bottom:1px solid var(--border)">
                                <div>
                                    <a href="/assignments/<?= htmlspecialchars($a['id']) ?>">
                                        <?= htmlspecialchars($a['title']) ?>
                                    </a>
                                    <div class="text-muted text-xs">
                                        <?= (int)$a['correction_count'] ?> correction<?= $a['correction_count'] != 1 ? 's' : '' ?>
                                    </div>
                                </div>
                                <a href="/assignments/<?= htmlspecialchars($a['id']) ?>"
                                   class="btn btn-secondary btn-sm">Ouvrir</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
