<?php
/**
 * 403 Forbidden error page.
 */
$pageTitle = 'Accès refusé';
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php if (isset($_SESSION['teacher_id'])): ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>
<?php endif; ?>
<div class="container page-content" style="text-align:center;padding:4rem 1rem">
    <h1 style="font-size:3rem;font-weight:800;color:var(--text-muted)">403</h1>
    <p style="font-size:1.1rem;margin:.75rem 0 1.5rem">Vous n'êtes pas autorisé à accéder à cette ressource.</p>
    <a href="/" class="btn btn-primary">Retour à l'accueil</a>
</div>
<?php require __DIR__ . '/../layout/foot.php'; ?>
