<nav class="navbar">
    <a href="/dashboard" class="navbar-brand">🎙 <?= htmlspecialchars(APP_NAME) ?></a>
    <?php
    $__uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    function __navActive(string $prefix, string $uri): string {
        return str_starts_with($uri, $prefix) ? ' active' : '';
    }
    ?>
    <ul class="navbar-links">
        <li><a href="/groups"     class="<?= __navActive('/groups', $__uri) ?>">Classes</a></li>
        <li><a href="/assignments" class="<?= __navActive('/assignments', $__uri) ?>">Devoirs</a></li>
        <li><a href="/dashboard"  class="<?= (__navActive('/dashboard', $__uri) || __navActive('/progress', $__uri) || __navActive('/bulletins', $__uri) || $__uri === '/') ? 'active' : '' ?>">Tableau de bord</a></li>
    </ul>
    <div class="navbar-user">
        <?php
        $pendingBell = 0;
        if (\Maya\Auth::isLoggedIn()) {
            $tid = \Maya\Auth::teacherId();
            $row = \Maya\Database::getInstance()->fetchOne(
                'SELECT COUNT(*) AS n FROM corrections WHERE teacher_id = ? AND student_comment IS NOT NULL AND teacher_read_comment = 0',
                [$tid]
            );
            $pendingBell = (int) ($row['n'] ?? 0);
        }
        ?>
        <a href="/dashboard#corrections" class="navbar-bell" title="Réponses élèves non lues">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <?php if ($pendingBell > 0): ?>
                <span class="navbar-bell-badge"><?= $pendingBell ?></span>
            <?php endif; ?>
        </a>
        <?php
        $teacher = \Maya\Auth::teacher();
        $dname   = $teacher['displayName'] ?? '';
        $avatarImg = '/assets/img/teacher.png';
        ?>
        <img src="<?= $avatarImg ?>" alt="" class="navbar-avatar">
        <span class="navbar-user-name"><?= htmlspecialchars($dname) ?></span>
        <button class="navbar-hamburger" id="nav-hamburger" aria-label="Menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <form method="POST" action="/logout" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn-ghost btn-sm">Déconnexion</button>
        </form>
    </div>
</nav>
<div class="navbar-drawer" id="navbar-drawer" aria-hidden="true">
    <a href="/groups">📚 Classes</a>
    <a href="/assignments">📝 Devoirs</a>
    <a href="/dashboard">🏠 Tableau de bord</a>
    <form method="POST" action="/logout" style="margin:0">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
        <button type="submit">🚪 Déconnexion</button>
    </form>
</div>

