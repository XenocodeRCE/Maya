<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        body { background: var(--bg); display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .access-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border, #d4e8c4);
            border-radius: 24px;
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 4px 24px rgba(48,61,46,.12);
        }
        .access-card h1 { font-size: 1.4rem; font-weight: 800; margin-bottom: .4rem; }
        .access-card p  { font-size: .9rem; color: var(--text-muted); margin-bottom: 1.75rem; }
        .code-input {
            width: 100%;
            text-align: center;
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
            padding: .65rem .75rem;
            border: 2px solid var(--border);
            border-radius: 10px;
            background: var(--bg);
            color: var(--text);
            margin-bottom: 1rem;
            transition: border-color .15s;
        }
        .code-input:focus { outline: none; border-color: #385039; box-shadow: 0 0 0 3px rgba(56,80,57,.15); }
        .btn-access {
            width: 100%;
            padding: .75rem;
            background: #82ab5b;
            color: #2b3d2c;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s, box-shadow .15s;
        }
        .btn-access:hover { background: #93c76c; box-shadow: 0 0 0 3px rgba(168,228,122,.35); }
        .hint { margin-top: 1.25rem; font-size: .8rem; color: var(--text-muted); }
    </style>
</head>
<body>
    <div class="access-card">
        <div style="font-size:2.5rem;margin-bottom:.75rem">🎧</div>
        <h1>Ma correction</h1>
        <p>Entrez le code d'accès qui figure sur votre copie.</p>
        <form method="GET" action="/s" onsubmit="redirectCode(event)">
            <input class="code-input" type="text" name="code" id="code-input"
                   placeholder="A1B2C3"
                   maxlength="10"
                   autocomplete="off"
                   autofocus>
            <button type="submit" class="btn-access">Accéder à ma correction →</button>
        </form>
        <p class="hint">Le code est imprimé sur votre copie rendue, à côté du QR code.</p>
    </div>
    <script>
    // Auto-uppercase + trim spaces as the user types
    document.getElementById('code-input').addEventListener('input', function () {
        var pos = this.selectionStart;
        this.value = this.value.toUpperCase().replace(/\s/g, '');
        this.setSelectionRange(pos, pos);
    });
    function redirectCode(e) {
        e.preventDefault();
        var code = document.getElementById('code-input').value.trim();
        if (code) window.location.href = '/s/' + encodeURIComponent(code);
    }
    </script>
</body>
</html>
