<nav class="navbar">
    <a href="/dashboard" class="navbar-brand">🎙 <?= htmlspecialchars(APP_NAME) ?></a>
    <ul class="navbar-links">
        <li><a href="/groups">Classes</a></li>
        <li><a href="/assignments">Devoirs</a></li>
        <li><a href="/dashboard">Tableau de bord</a></li>
    </ul>
    <div class="navbar-user">
        <span><?= htmlspecialchars(\Maya\Auth::teacher()['displayName'] ?? '') ?></span>
        <form method="POST" action="/logout" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn-ghost btn-sm">Déconnexion</button>
        </form>
    </div>
</nav>
