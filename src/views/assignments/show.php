<?php
$pageTitle = htmlspecialchars($assignment['title']) . ' — ' . APP_NAME;
$bodyClass = 'app-page';
$badges = [
    'draft'      => ['gray',   'Brouillon'],
    'recording'  => ['yellow', 'Enregistrement'],
    'processing' => ['blue',   'Traitement IA'],
    'published'  => ['green',  'Publié'],
    'absent'     => ['gray',   'Absent'],
];
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <div>
            <h1><?= htmlspecialchars($assignment['title']) ?></h1>
            <span class="text-muted text-sm">
                <?php if (!empty($assignmentGroups)): ?>
                    <?= htmlspecialchars(implode(', ', array_column($assignmentGroups, 'name'))) ?> ·
                <?php endif; ?>
                <?= count($corrections) ?> correction<?= count($corrections) !== 1 ? 's' : '' ?>
            </span>
        </div>
        <div class="flex gap-2">
            <?php if (!empty($corrections)): ?>
                <a href="/assignments/<?= htmlspecialchars($assignment['id']) ?>/qr-print"
                   target="_blank" class="btn btn-secondary btn-sm">🖨 Imprimer les QR codes</a>
            <?php endif; ?>
            <a href="/assignments" class="btn btn-secondary btn-sm">← Devoirs</a>
            <form method="POST" action="/assignments/<?= htmlspecialchars($assignment['id']) ?>/archive"
                  onsubmit="return confirm('Archiver ce devoir ?')">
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

    <!-- Criteria summary -->
    <?php if (!empty($criteria)): ?>
        <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem">
            <?php foreach ($criteria as $c): ?>
                <span class="badge badge-blue" style="<?= $c['color'] ? 'background:' . htmlspecialchars($c['color']) . '22;color:' . htmlspecialchars($c['color']) : '' ?>">
                    <?= htmlspecialchars($c['name']) ?> / <?= $c['max_points'] ?>
                </span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start">

        <!-- Corrections list -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Corrections</span>
                <?php if (!empty($studentsWithoutCorrection)): ?>
                    <a href="/corrections/create?assignment_id=<?= htmlspecialchars($assignment['id']) ?>"
                       class="btn btn-primary btn-sm">+ Nouvelle correction</a>
                <?php endif; ?>
            </div>
            <div class="card-body" style="padding:0">
                <?php if (empty($corrections)): ?>
                    <div class="empty-state" style="padding:2rem">
                        <p class="text-muted">Aucune correction pour ce devoir.</p>
                        <a href="/corrections/create?assignment_id=<?= htmlspecialchars($assignment['id']) ?>"
                           class="btn btn-primary" style="margin-top:.75rem">Commencer une correction</a>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Élève</th>
                                <th>Statut</th>
                                <th>Note</th>
                                <th>Réponse</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($corrections as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars($c['student_name']) ?></td>
                                    <td>
                                        <?php [$bc, $bl] = $badges[$c['status']] ?? ['gray', $c['status']]; ?>
                                        <span class="badge badge-<?= $bc ?>"><?= htmlspecialchars($bl) ?></span>
                                    </td>
                                    <td class="text-sm">
                                        <?php
                                        $competencyLabels = ['not_acquired' => 'Non acquis', 'in_progress' => 'En cours', 'acquired' => 'Acquis', 'exceeds' => 'Dépassé'];
                                        if ($assignment['global_evaluation_mode'] === 'competency'):
                                            echo $c['global_competency_level']
                                                ? htmlspecialchars($competencyLabels[$c['global_competency_level']] ?? $c['global_competency_level'])
                                                : '—';
                                        elseif ($c['global_grade'] !== null):
                                            echo htmlspecialchars((string)$c['global_grade']) . ' / ' . $assignment['global_max_points'];
                                        else:
                                            echo '—';
                                        endif;
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($c['student_comment'] && !$c['teacher_read_comment']): ?>
                                            <span class="badge badge-yellow">Nouveau ✉</span>
                                        <?php elseif ($c['student_comment']): ?>
                                            <span class="badge badge-gray">Lu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="/corrections/<?= htmlspecialchars($c['id']) ?>"
                                           class="btn btn-secondary btn-sm">Ouvrir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: create correction for remaining students -->
        <?php if (!empty($studentsWithoutCorrection)): ?>
            <div class="card">
                <div class="card-header"><span class="card-title">Élèves sans correction</span></div>
                <div class="card-body" style="padding:0">
                    <ul style="list-style:none;padding:0">
                        <?php foreach ($studentsWithoutCorrection as $s): ?>
                            <li style="display:flex;align-items:center;justify-content:space-between;padding:.6rem 1.25rem;border-bottom:1px solid var(--border)">
                                <span class="text-sm"><?= htmlspecialchars($s['display_name']) ?></span>
                                <a href="/corrections/create?assignment_id=<?= htmlspecialchars($assignment['id']) ?>&student_id=<?= htmlspecialchars($s['id']) ?>"
                                   class="btn btn-primary btn-sm">+ Correction</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
