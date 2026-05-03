<?php
// Public student page — no teacher auth
$competencyLabels = [
    'not_acquired' => 'Non acquis',
    'in_progress'  => 'En cours',
    'acquired'     => 'Acquis',
    'exceeds'      => 'Dépassé',
];
$competencyColors = [
    'not_acquired' => ['bg'=>'#f5e7e6','color'=>'#9a4840'],
    'in_progress'  => ['bg'=>'#f5eedc','color'=>'#9a6b1e'],
    'acquired'     => ['bg'=>'#caddb8','color'=>'#385039'],
    'exceeds'      => ['bg'=>'#dceef5','color'=>'#36637f'],
];

// Map criterion name keywords → icon — unused, kept for reference
// function criterionIcon(…) { … }

// Circular SVG gauge params
$globalGrade = $correction['global_grade'];
$globalMax   = (int)($correction['global_max_points'] ?? 20);
$gaugePct    = ($globalGrade !== null && $globalMax > 0)
    ? min((float)$globalGrade / $globalMax, 1)
    : 0;
$gaugeCirc   = 2 * M_PI * 54; // r=54
$gaugeDash   = round($gaugePct * $gaugeCirc, 1);
$gaugeStroke = $gaugePct >= 0.7 ? '#82ab5b' : ($gaugePct >= 0.5 ? '#b8842a' : '#b85c52');

// Last audio segment
$lastSegment = !empty($timeline) ? end($timeline) : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        /* ── Student page overrides ── */
        body { background: var(--bg); }

        .student-page {
            max-width: 820px;
            margin: 0 auto;
            padding: 2rem 1rem 3rem;
        }

        .student-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            align-items: start;
            margin-bottom: 1.25rem;
        }

        /* Cards — keep global .card styles, just soften radius */
        .student-page .card {
            border-radius: var(--radius-lg);
            border-color: var(--border);
            box-shadow: var(--shadow);
        }
        .student-page .card-header {
            padding: .85rem 1.1rem .7rem;
            border-bottom-color: var(--border);
            font-size: .9rem;
        }

        /* Circular gauge */
        .score-gauge-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.25rem 1rem .5rem;
        }
        .score-gauge-svg { transform: rotate(-90deg); }
        .score-center {
            font-size: 2.2rem;
            font-weight: 900;
            color: #1a1a1a;
            line-height: 1;
        }
        .score-denom {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        .score-label {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--text);
            margin-top: .6rem;
            text-align: center;
        }

        /* Criteria rows */
        .criteria-list { padding: .75rem 1rem 1rem; }
        .criteria-list h4 {
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--text-muted);
            margin: 0 0 .6rem;
        }
        .s-criterion-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .5rem .8rem;
            border-radius: var(--radius);
            margin-bottom: .4rem;
        }
        .s-criterion-row:last-child { margin-bottom: 0; }
        .s-criterion-name {
            font-size: .9rem;
            font-weight: 700;
        }

        /* Waveform player */
        .maya-player-wrap {
            background: var(--bg);
            border-radius: var(--radius);
            padding: .5rem .75rem;
            display: flex;
            align-items: center;
            gap: .6rem;
            margin-bottom: .75rem;
        }
        .maya-player-wrap #s-waveform {
            flex: 1; min-width: 0; height: 44px;
        }
        .s-player-btn {
            flex-shrink: 0;
            width: 34px; height: 34px;
            border-radius: 50%;
            border: 1.5px solid var(--border);
            background: var(--surface);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .85rem;
        }

        /* Reactions */
        .reaction-btns { display: flex; gap: .5rem; flex-wrap: wrap; }
        .reaction-btn {
            padding: .35rem .9rem;
            border: 1.5px solid var(--border);
            border-radius: 99px;
            background: var(--surface);
            cursor: pointer;
            font-size: .875rem;
            font-weight: 500;
            transition: background .15s, border-color .15s;
        }
        .reaction-btn.active {
            background: var(--primary-light);
            border-color: var(--primary);
            color: var(--primary-dark);
            font-weight: 700;
        }

        /* Text */
        .ai-synthesis-text,
        .transcription-text {
            font-size: .88rem;
            line-height: 1.7;
            color: var(--text);
            white-space: pre-wrap;
        }

        /* Message bubbles */
        .msg-bubble-student {
            background: var(--primary-light);
            border-radius: 0 var(--radius) var(--radius) var(--radius);
            padding: .55rem .85rem;
            font-size: .88rem;
        }
        .msg-bubble-teacher {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius) 0 var(--radius) var(--radius);
            padding: .55rem .85rem;
            font-size: .88rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .student-grid { grid-template-columns: 1fr; }
            .student-page { padding: 1.25rem .75rem 2rem; }
        }
    </style>
</head>
<body>
<div class="student-page">

    <!-- Header -->
    <div style="text-align:center;margin-bottom:1.75rem">
        <div style="font-size:2rem;margin-bottom:.4rem">🎙</div>
        <h1 style="font-size:1.35rem;font-weight:900;margin:0 0 .2rem">
            <?= htmlspecialchars($correction['assignment_title']) ?>
        </h1>
        <p style="color:var(--text-muted);font-size:.88rem;margin:0">
            Correction de <?= htmlspecialchars($correction['student_name']) ?>
        </p>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom:1rem">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <div class="student-grid">

        <!-- ── Score Dashboard ────────────────────────────────── -->
        <div class="card">
            <div class="card-header">📊 Score Dashboard</div>

            <?php if ($globalGrade !== null): ?>
            <!-- Circular gauge -->
            <div class="score-gauge-wrap">
                <div style="position:relative;width:140px;height:140px;display:flex;align-items:center;justify-content:center">
                    <svg class="score-gauge-svg" width="140" height="140" viewBox="0 0 140 140">
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#e6e6ec" stroke-width="11"/>
                        <circle cx="70" cy="70" r="54" fill="none"
                                stroke="<?= $gaugeStroke ?>" stroke-width="11"
                                stroke-linecap="round"
                                stroke-dasharray="<?= $gaugeDash ?> <?= round($gaugeCirc, 1) ?>"
                                stroke-dashoffset="0"/>
                    </svg>
                    <div style="position:absolute;text-align:center">
                        <span class="score-center"><?= htmlspecialchars((string)$globalGrade) ?></span>
                        <span class="score-denom"> / <?= $globalMax ?></span>
                    </div>
                </div>
                <?php if ($correction['global_comment']): ?>
                    <div class="score-label"><?= htmlspecialchars($correction['global_comment']) ?></div>
                <?php endif; ?>
            </div>
            <?php elseif ($correction['global_competency_level']): ?>
            <div style="padding:1.25rem;text-align:center">
                <?php $cl = $correction['global_competency_level']; $cc = $competencyColors[$cl] ?? ['bg'=>'#e6e6ec','color'=>'#1c2719']; ?>
                <span style="display:inline-block;padding:.5rem 1.2rem;border-radius:99px;font-weight:700;font-size:1.1rem;background:<?= $cc['bg'] ?>;color:<?= $cc['color'] ?>">
                    <?= htmlspecialchars($competencyLabels[$cl] ?? $cl) ?>
                </span>
                <?php if ($correction['global_comment']): ?>
                    <div class="score-label" style="margin-top:.75rem"><?= htmlspecialchars($correction['global_comment']) ?></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($criteria)): ?>
            <!-- Criteria list -->
            <div class="criteria-list">
                <h4>Évaluation par critère</h4>
                <?php foreach ($criteria as $c):
                    if ($correction['criteria_evaluation_mode'] === 'competency' && $c['competency_level']) {
                        $cl  = $c['competency_level'];
                        $cc  = $competencyColors[$cl] ?? ['bg'=>'#e6e6ec','color'=>'#1c2719'];
                        $rowBg     = $cc['bg'];
                        $pillColor = $cc['color'];
                        $pillText  = $competencyLabels[$cl] ?? $cl;
                    } elseif ($c['grade'] !== null) {
                        $rowBg     = '#e6e6ec';
                        $pillColor = '#1a1a1a';
                        $pillText  = $c['grade'] . ' / ' . (int)$c['max_points'];
                    } else {
                        $rowBg = '#e6e6ec'; $pillColor = 'var(--text-muted)'; $pillText = null;
                    }
                ?>
                <div class="s-criterion-row" style="background:<?= htmlspecialchars($rowBg) ?>">
                    <span class="s-criterion-name" style="color:<?= htmlspecialchars($pillColor) ?>"><?= htmlspecialchars($c['name']) ?></span>
                    <?php if ($pillText): ?>
                        <span style="font-size:.82rem;font-weight:700;color:<?= htmlspecialchars($pillColor) ?>">
                            <?= htmlspecialchars($pillText) ?>
                        </span>
                    <?php else: ?>
                        <span style="color:var(--text-muted);font-size:.8rem">—</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ── Correction Resources ───────────────────────────── -->
        <div class="card">
            <div class="card-header">📋 Correction Resources</div>
            <div style="padding:.85rem 1rem;display:flex;flex-direction:column;gap:1.1rem">

                <?php if ($lastSegment): ?>
                <!-- Waveform player -->
                <div>
                    <div style="font-size:.82rem;font-weight:700;margin-bottom:.5rem;color:var(--text)">🔊 Écouter la correction</div>
                    <div class="maya-player-wrap">
                        <button id="s-play-btn" class="s-player-btn" title="Lecture">▶</button>
                        <div id="s-waveform" style="flex:1;min-width:0;height:44px;border-radius:8px;overflow:hidden;position:relative"></div>
                        <button id="s-vol-btn" style="flex-shrink:0;background:none;border:none;font-size:1.1rem;cursor:pointer;color:var(--text-muted)" title="Volume">🔊</button>
                        <button id="s-skip-btn" style="flex-shrink:0;background:none;border:none;font-size:.8rem;cursor:pointer;color:var(--text-muted);padding:.2rem" title="+10s">⏩</button>
                    </div>
                    <div class="reaction-btns" id="reactions">
                        <?php
                        $currentReaction = $listenEvent['reaction'] ?? null;
                        $reactions = ['understood' => '✅ Compris', 'confused' => '❓ Pas compris', 'noted' => '📝 Noté'];
                        foreach ($reactions as $val => $label): ?>
                            <button class="reaction-btn <?= $currentReaction === $val ? 'active' : '' ?>"
                                    data-reaction="<?= $val ?>"
                                    data-code="<?= htmlspecialchars($correction['access_code']) ?>">
                                <?= $label ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($correction['ai_suggested_comment']): ?>
                <!-- AI Synthesis -->
                <div>
                    <div style="font-size:.82rem;font-weight:700;margin-bottom:.4rem;color:var(--text)">🤖 Synthèse IA</div>
                    <?php
                    // Try to render as bullet list if lines start with '-' or '•', else pre-wrap
                    $synth = trim($correction['ai_suggested_comment']);
                    $lines = array_filter(array_map('trim', explode("\n", $synth)));
                    $isList = count(array_filter($lines, fn($l) => str_starts_with($l, '-') || str_starts_with($l, '•') || str_starts_with($l, '*'))) > 1;
                    ?>
                    <?php if ($isList): ?>
                        <ul style="margin:0;padding-left:1.2rem;font-size:.88rem;line-height:1.7;color:var(--text)">
                            <?php foreach ($lines as $line):
                                $line = ltrim($line, '-•* ');
                                if ($line === '') continue;
                            ?>
                                <li style="margin-bottom:.3rem"><?= htmlspecialchars($line) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="ai-synthesis-text" style="margin:0"><?= nl2br(htmlspecialchars($synth)) ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($correction['transcription']): ?>
                <!-- Transcription -->
                <div>
                    <div style="font-size:.82rem;font-weight:700;margin-bottom:.4rem;color:var(--text-muted)">📝 Transcription</div>
                    <p class="transcription-text" style="margin:0"><?= nl2br(htmlspecialchars(trim($correction['transcription']))) ?></p>
                </div>
                <?php endif; ?>

            </div>
        </div>

    </div><!-- /student-grid -->

    <!-- ── Fiches de remédiation ─────────────────────────────── -->
    <?php if (!empty($attachedFolios)): ?>
        <div class="card" style="margin-bottom:1rem">
            <div class="card-header" style="padding:.75rem 1rem;font-weight:700">📚 Fiches de remédiation</div>
            <div style="padding:.5rem 1rem .75rem">
                <p class="text-sm text-muted" style="margin-bottom:.5rem">Votre professeur vous suggère de consulter les fiches suivantes :</p>
                <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem">
                    <?php foreach ($attachedFolios as $af): ?>
                        <li>
                            <a href="/folios/<?= htmlspecialchars($af['id']) ?>"
                               style="display:inline-flex;align-items:center;gap:.4rem;font-size:.9rem;color:var(--primary);font-weight:500">
                                <?php if ($af['code']): ?>
                                    <span style="background:#e9d5ff;color:#6b21a8;font-size:.7rem;font-weight:700;padding:.1rem .4rem;border-radius:4px"><?= htmlspecialchars($af['code']) ?></span>
                                <?php endif; ?>
                                <?= htmlspecialchars($af['title']) ?> →
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- ── Message card ──────────────────────────────────────── -->
    <?php if ($correction['allow_feedback']): ?>
        <?php
        $rawComment = $correction['student_comment'] ?? null;
        $studentMessages = [];
        if ($rawComment !== null) {
            $decoded = json_decode($rawComment, true);
            $studentMessages = is_array($decoded)
                ? $decoded
                : [['msg' => $rawComment, 'at' => $correction['student_commented_at'] ?? '']];
        }
        $teacherReply     = $correction['teacher_reply'] ?? null;
        $teacherRepliedAt = $correction['teacher_replied_at'] ?? null;
        ?>
        <div class="card">
            <div class="card-header">💬 Laisser un message</div>
            <div style="padding:.85rem 1rem">
                <?php if (!empty($studentMessages) || $teacherReply): ?>
                    <div style="display:flex;flex-direction:column;gap:.65rem;margin-bottom:.9rem">
                        <?php foreach ($studentMessages as $i => $entry): ?>
                            <div>
                                <div style="font-size:.7rem;color:black;font-weight:700;margin-bottom:.2rem">
                                    Vous · <?= htmlspecialchars(substr($entry['at'], 0, 10)) ?>
                                </div>
                                <div class="msg-bubble-student"><?= nl2br(htmlspecialchars($entry['msg'])) ?></div>
                            </div>
                            <?php
                            $isLast = ($i === count($studentMessages) - 1);
                            $nextAt = $studentMessages[$i + 1]['at'] ?? PHP_INT_MAX;
                            $showReply = $teacherReply && $teacherRepliedAt
                                && ($isLast || $teacherRepliedAt < $nextAt);
                            if ($showReply): ?>
                                <div style="margin-left:2rem">
                                    <div style="font-size:.7rem;color:#9ca3af;font-weight:700;margin-bottom:.2rem;text-align:right">
                                        Professeur · <?= htmlspecialchars(substr($teacherRepliedAt, 0, 10)) ?>
                                    </div>
                                    <div class="msg-bubble-teacher"><?= nl2br(htmlspecialchars($teacherReply)) ?></div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($teacherReply && empty($studentMessages)): ?>
                            <div style="margin-left:2rem">
                                <div style="font-size:.7rem;color:#9ca3af;font-weight:700;margin-bottom:.2rem;text-align:right">
                                    Professeur · <?= htmlspecialchars(substr($teacherRepliedAt ?? '', 0, 10)) ?>
                                </div>
                                <div class="msg-bubble-teacher"><?= nl2br(htmlspecialchars($teacherReply)) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="/s/<?= rawurlencode($correction['access_code']) ?>/feedback">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <textarea name="comment" rows="3" maxlength="2000" required
                              placeholder="<?= empty($studentMessages) ? 'Posez une question ou laissez un commentaire…' : 'Ajouter un message…' ?>"
                              style="width:100%;padding:.55rem .85rem;border:1.5px solid #e6e6ec;border-radius:10px;font-size:.9rem;font-family:inherit;resize:vertical;background:#f4f4f4"></textarea>
                    <button type="submit" class="btn btn-primary" style="margin-top:.6rem;width:100%">Envoyer</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

</div><!-- /student-page -->

<?php if ($lastSegment): ?>
<script src="/assets/js/audio-player.js"></script>
<script>
(function () {
    const segUrl  = <?= json_encode($lastSegment['source_url']) ?>;
    const code    = <?= json_encode($correction['access_code']) ?>;
    const csrf    = <?= json_encode(\Maya\Auth::csrfToken()) ?>;

    const elWave = document.getElementById('s-waveform');
    const elPlay = document.getElementById('s-play-btn');
    const elVol  = document.getElementById('s-vol-btn');
    const elSkip = document.getElementById('s-skip-btn');

    const mp = new MayaPlayer(elWave, segUrl);

    elPlay.addEventListener('click', () => mp.playPause());
    mp.on('play',   () => { elPlay.textContent = '⏸'; });
    mp.on('pause',  () => { elPlay.textContent = '▶'; });
    mp.on('finish', () => { elPlay.textContent = '▶'; });

    // Volume toggle
    let muted = false;
    elVol.addEventListener('click', () => {
        muted = !muted;
        mp.audio.muted = muted;
        elVol.textContent = muted ? '🔇' : '🔊';
    });

    // Skip +10s
    elSkip.addEventListener('click', () => {
        if (mp.audio) mp.audio.currentTime = Math.min(mp.audio.currentTime + 10, mp.audio.duration || 0);
    });

    // Listen tracking
    let listenTracked = false;
    mp.on('play', () => {
        if (listenTracked) return;
        listenTracked = true;
        fetch('/s/' + encodeURIComponent(code) + '/listen', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=' + encodeURIComponent(csrf)
        });
    });
    mp.on('finish', () => {
        fetch('/s/' + encodeURIComponent(code) + '/listen', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=' + encodeURIComponent(csrf) + '&listened_full=1'
        });
    });
})();
</script>
<?php endif; ?>

<script>
// Reaction buttons
document.querySelectorAll('.reaction-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.reaction-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const code     = this.dataset.code;
        const reaction = this.dataset.reaction;
        fetch('/s/' + encodeURIComponent(code) + '/listen', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=<?= urlencode(\Maya\Auth::csrfToken()) ?>&reaction=' + encodeURIComponent(reaction)
        });
    });
});
</script>
</body>
</html>
