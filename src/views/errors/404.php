<?php $pageTitle = '404 — Page introuvable'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;text-align:center;padding:2rem">
    <div>
        <div style="font-size:4rem;margin-bottom:1rem">🔍</div>
        <h1 style="font-size:2rem;font-weight:800;margin-bottom:.5rem">404</h1>
        <p style="color:var(--text-muted);margin-bottom:1.5rem">Cette page n'existe pas.</p>
        <a href="/dashboard" class="btn btn-primary">Retour au tableau de bord</a>
    </div>
</div>
<?php require __DIR__ . '/../layout/foot.php'; ?>
