/**
 * Maya — Audio Recorder
 *
 * Single-segment model: one active recording at a time.
 * Waveform always visible (placeholder when no audio).
 * Uses MayaPlayer (audio-player.js) for waveform + playback.
 * Uses Web Audio AnalyserNode for live recording visualization.
 *
 * Globals expected from host page:
 *   CORRECTION_ID, CSRF_TOKEN, LAST_SEGMENT_URL, LAST_SEGMENT_ID
 */

(function () {
    'use strict';

    const uploadUrl   = '/api/corrections/' + CORRECTION_ID + '/upload';
    const progressUrl = '/api/corrections/' + CORRECTION_ID + '/progress';

    let mediaRecorder  = null;
    let audioChunks    = [];
    let recording      = false;
    let startTime      = null;
    let timerInterval  = null;

    // Live animation state (during recording)
    let liveAudioCtx   = null;
    let analyserNode   = null;
    let liveAnimId     = null;
    let liveCanvas     = null;

    // Single player instance
    let mainPlayer     = null;

    // UI refs
    let elBtn, elStatus, elTimer, elWave, elProgress, elProgressBar,
        elProgressText, elPlayBtn, elVolBtn, elDeleteBtn, elAnalyzeSection;

    // -------------------------------------------------------------------------
    // Init
    // -------------------------------------------------------------------------

    function init() {
        elBtn            = document.getElementById('record-btn');
        elStatus         = document.getElementById('record-status');
        elTimer          = document.getElementById('record-timer');
        elWave           = document.getElementById('waveform');
        elProgress       = document.getElementById('upload-progress');
        elProgressBar    = document.getElementById('upload-progress-bar');
        elProgressText   = document.getElementById('upload-progress-text');
        elPlayBtn        = document.getElementById('player-play-btn');
        elVolBtn         = document.getElementById('player-vol-btn');
        elDeleteBtn      = document.getElementById('player-delete-btn');
        elAnalyzeSection = document.getElementById('analyze-section');

        if (!elBtn || !elWave) return;

        elBtn.addEventListener('click', toggleRecording);

        if (elPlayBtn) {
            elPlayBtn.addEventListener('click', function () {
                if (mainPlayer) mainPlayer.playPause();
            });
        }

        if (elVolBtn) {
            elVolBtn.addEventListener('click', function () {
                if (!mainPlayer) return;
                mainPlayer.audio.muted = !mainPlayer.audio.muted;
                elVolBtn.style.opacity = mainPlayer.audio.muted ? '0.4' : '1';
            });
        }

        if (elDeleteBtn) {
            elDeleteBtn.addEventListener('click', deleteMainSegment);
        }

        // Always init a player on the waveform (placeholder if no URL)
        var url = (typeof LAST_SEGMENT_URL === 'string' && LAST_SEGMENT_URL) ? LAST_SEGMENT_URL : null;
        mainPlayer = new MayaPlayer(elWave, url);
        if (url) {
            bindPlayerButtons();
        }

        initAnalyzeBtn();
    }

    // -------------------------------------------------------------------------
    // Player buttons binding
    // -------------------------------------------------------------------------

    function bindPlayerButtons() {
        if (!mainPlayer) return;
        mainPlayer.on('play',   function () {
            if (elPlayBtn) elPlayBtn.textContent = '\u23f8';
        });
        mainPlayer.on('pause',  function () {
            if (elPlayBtn) elPlayBtn.textContent = '\u25b6';
        });
        mainPlayer.on('finish', function () {
            if (elPlayBtn) elPlayBtn.textContent = '\u25b6';
        });
    }

    function showControls() {
        if (elPlayBtn)   elPlayBtn.style.visibility   = 'visible';
        if (elVolBtn)    elVolBtn.style.visibility     = 'visible';
        if (elDeleteBtn) elDeleteBtn.style.visibility  = 'visible';
    }

    function hideControls() {
        if (elPlayBtn)   elPlayBtn.style.visibility   = 'hidden';
        if (elVolBtn)    elVolBtn.style.visibility     = 'hidden';
        if (elDeleteBtn) elDeleteBtn.style.visibility  = 'hidden';
    }

    // -------------------------------------------------------------------------
    // Live waveform during recording (AnalyserNode)
    // -------------------------------------------------------------------------

    function startLiveAnimation(stream) {
        // Pause existing player but keep it alive; hide controls during recording
        if (mainPlayer && !mainPlayer.paused) mainPlayer.playPause();
        hideControls();

        liveAudioCtx = new (window.AudioContext || window.webkitAudioContext)();
        var source   = liveAudioCtx.createMediaStreamSource(stream);
        analyserNode = liveAudioCtx.createAnalyser();
        analyserNode.fftSize = 128;
        source.connect(analyserNode);

        liveCanvas = document.createElement('canvas');
        liveCanvas.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;display:block';
        elWave.appendChild(liveCanvas);

        var freqData = new Uint8Array(analyserNode.frequencyBinCount);

        function draw() {
            liveAnimId = requestAnimationFrame(draw);
            var w = elWave.offsetWidth  || 200;
            var h = elWave.offsetHeight || 52;
            liveCanvas.width  = w;
            liveCanvas.height = h;

            analyserNode.getByteFrequencyData(freqData);
            var ctx = liveCanvas.getContext('2d');
            ctx.clearRect(0, 0, w, h);

            var n   = freqData.length;
            var tw  = w / n;
            var bw  = Math.max(2, tw * 0.6);
            var mid = h / 2;

            for (var i = 0; i < n; i++) {
                var barH = Math.max(2, (freqData[i] / 255) * mid * 0.82);
                var x    = i * tw + (tw - bw) / 2;
                ctx.fillStyle = '#86c96a';
                ctx.beginPath();
                if (ctx.roundRect) {
                    ctx.roundRect(x, mid - barH, bw, barH * 2, Math.min(bw / 2, 3));
                } else {
                    ctx.rect(x, mid - barH, bw, barH * 2);
                }
                ctx.fill();
            }
        }
        draw();
    }

    function stopLiveAnimation() {
        if (liveAnimId)   { cancelAnimationFrame(liveAnimId); liveAnimId = null; }
        if (liveAudioCtx) { liveAudioCtx.close(); liveAudioCtx = null; }
        analyserNode = null;
        if (liveCanvas && liveCanvas.parentNode) liveCanvas.parentNode.removeChild(liveCanvas);
        liveCanvas = null;
    }

    // -------------------------------------------------------------------------
    // Recording
    // -------------------------------------------------------------------------

    async function toggleRecording() {
        if (recording) { stopRecording(); } else { await startRecording(); }
    }

    async function startRecording() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('L\'acc\u00e8s au microphone n\u00e9cessite HTTPS ou localhost.', 'error');
            return;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            audioChunks  = [];

            startLiveAnimation(stream);

            const options = getSupportedMimeType();
            mediaRecorder = options
                ? new MediaRecorder(stream, { mimeType: options })
                : new MediaRecorder(stream);

            mediaRecorder.addEventListener('dataavailable', function (e) {
                if (e.data.size > 0) audioChunks.push(e.data);
            });
            mediaRecorder.addEventListener('stop', function () {
                stream.getTracks().forEach(function (t) { t.stop(); });
                onRecordingComplete();
            });

            mediaRecorder.start(1000);
            recording     = true;
            startTime     = Date.now();
            timerInterval = setInterval(updateTimer, 500);

            elBtn.textContent = '\u23f9 Arr\u00eater';
            elBtn.className   = 'btn btn-danger';
            setStatus('Enregistrement en cours\u2026', 'recording');

        } catch (err) {
            if (err.name === 'NotAllowedError') {
                setStatus('Microphone refus\u00e9. Autorisez l\'acc\u00e8s et r\u00e9essayez.', 'error');
            } else {
                setStatus('Erreur microphone\u00a0: ' + err.message, 'error');
            }
        }
    }

    function stopRecording() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop();
        recording = false;
        clearInterval(timerInterval);
        stopLiveAnimation();
        elBtn.textContent = '\u25cf Enregistrer';
        elBtn.className   = 'btn btn-primary';
        setStatus('Traitement\u2026', 'loading');
    }

    async function onRecordingComplete() {
        const mimeType = mediaRecorder.mimeType || 'audio/webm';
        const blob     = new Blob(audioChunks, { type: mimeType });
        const duration = (Date.now() - startTime) / 1000;
        await uploadBlob(blob, mimeType, duration);
    }

    // -------------------------------------------------------------------------
    // Upload
    // -------------------------------------------------------------------------

    async function uploadBlob(blob, mimeType, duration) {
        showProgress(0, 'Envoi\u2026');

        const ext      = mimeType.includes('ogg') ? 'ogg' : mimeType.includes('wav') ? 'wav' : 'webm';
        const formData = new FormData();
        formData.append('audio',    blob, 'recording.' + ext);
        formData.append('duration', duration.toFixed(2));
        formData.append('_csrf',    CSRF_TOKEN);

        try {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', uploadUrl);

            xhr.upload.addEventListener('progress', function (e) {
                if (e.lengthComputable) {
                    const pct = Math.round((e.loaded / e.total) * 100);
                    showProgress(pct, 'Envoi ' + pct + '%\u2026');
                }
            });

            xhr.addEventListener('load', function () {
                if (xhr.status === 200) {
                    const data = JSON.parse(xhr.responseText);
                    showProgress(100, 'Envoy\u00e9\u00a0!');
                    // Load new audio into player
                    if (mainPlayer) {
                        mainPlayer.loadUrl(data.url);
                        bindPlayerButtons();
                    }
                    if (elDeleteBtn) elDeleteBtn.dataset.segmentId = data.segment_id;
                    showControls();
                    if (elTimer) elTimer.textContent = '0:00';
                    setStatus('Audio enregistr\u00e9.', 'success');
                    showAnalyzeBtn();
                } else {
                    let msg = 'Erreur envoi';
                    try { msg = JSON.parse(xhr.responseText).error || msg; } catch (_) {}
                    setStatus('Erreur\u00a0: ' + msg, 'error');
                    hideProgress();
                }
            });

            xhr.addEventListener('error', function () {
                setStatus('Erreur r\u00e9seau lors de l\'envoi.', 'error');
                hideProgress();
            });

            xhr.send(formData);
        } catch (err) {
            setStatus('Erreur\u00a0: ' + err.message, 'error');
            hideProgress();
        }
    }

    // -------------------------------------------------------------------------
    // Analyze button
    // -------------------------------------------------------------------------

    function showAnalyzeBtn() {
        if (elAnalyzeSection) {
            elAnalyzeSection.style.display = 'flex';
        }
    }

    function initAnalyzeBtn() {
        const btn = document.getElementById('analyze-btn');
        if (!btn) return;
        btn.addEventListener('click', async function () {
            btn.disabled    = true;
            btn.textContent = '\u23f3 Lancement\u2026';
            const statusEl  = document.getElementById('analyze-status');
            try {
                const resp = await fetch('/api/corrections/' + CORRECTION_ID + '/analyze', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body:    '_csrf=' + encodeURIComponent(CSRF_TOKEN),
                });
                const data = await resp.json();
                if (resp.ok && data.ok) {
                    btn.textContent = '\u23f3 Analyse en cours\u2026';
                    if (statusEl) statusEl.textContent = '';
                    pollProgress();
                } else {
                    btn.disabled    = false;
                    btn.textContent = '\ud83e\udd16 Analyser avec l\'IA';
                    if (statusEl) statusEl.textContent = 'Erreur\u00a0: ' + (data.error || 'inconnue');
                }
            } catch (e) {
                btn.disabled    = false;
                btn.textContent = '\ud83e\udd16 Analyser avec l\'IA';
                if (statusEl) statusEl.textContent = 'Erreur r\u00e9seau.';
            }
        });
    }

    // -------------------------------------------------------------------------
    // SSE progress
    // -------------------------------------------------------------------------

    function pollProgress() {
        const es = new EventSource(progressUrl);
        es.addEventListener('message', function (e) {
            const data          = JSON.parse(e.data);
            const analyzeBtn    = document.getElementById('analyze-btn');
            const analyzeStatus = document.getElementById('analyze-status');

            if (data.status === 'completed') {
                setStatus('\u2705 Analyse IA termin\u00e9e. Rechargez pour voir les r\u00e9sultats.', 'success');
                if (analyzeBtn) analyzeBtn.textContent = '\u2705 Termin\u00e9 \u2014 rechargez la page';
                showReloadBanner();
                es.close();
            } else if (data.status === 'failed') {
                setStatus('\u26a0 L\'analyse IA a \u00e9chou\u00e9\u00a0: ' + (data.error || 'erreur inconnue'), 'error');
                if (analyzeBtn) { analyzeBtn.disabled = false; analyzeBtn.textContent = '\ud83e\udd16 R\u00e9essayer'; }
                if (analyzeStatus) analyzeStatus.textContent = data.error || 'Erreur inconnue';
                es.close();
            } else if (data.status === 'running') {
                setStatus('\u23f3 Analyse IA en cours (' + (data.progress || 0) + '%)\u2026', 'loading');
                if (analyzeBtn) analyzeBtn.textContent = '\u23f3 En cours (' + (data.progress || 0) + '%)\u2026';
            }
        });
        es.addEventListener('error', function () { es.close(); });
    }

    // -------------------------------------------------------------------------
    // Delete segment
    // -------------------------------------------------------------------------

    async function deleteMainSegment() {
        const segmentId = elDeleteBtn && elDeleteBtn.dataset.segmentId;
        if (!segmentId) return;
        if (!confirm('Supprimer cette prise audio ?')) return;

        const resp = await fetch(
            '/api/corrections/' + CORRECTION_ID + '/segments/' + segmentId,
            { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: '_method=DELETE&_csrf=' + encodeURIComponent(CSRF_TOKEN) }
        );

        if (resp.ok) {
            if (mainPlayer) {
                mainPlayer.destroy();
                // Reinit with placeholder
                mainPlayer = new MayaPlayer(elWave, null);
            }
            hideControls();
            if (elTimer) elTimer.textContent = '0:00';
            if (elAnalyzeSection) elAnalyzeSection.style.display = 'none';
            setStatus('Pr\u00eat', 'default');
        } else {
            alert('Impossible de supprimer la prise audio.');
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    function getSupportedMimeType() {
        const types = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/ogg'];
        return types.find(function (t) { return MediaRecorder.isTypeSupported(t); }) || null;
    }

    function updateTimer() {
        const elapsed = Math.floor((Date.now() - startTime) / 1000);
        const mm = String(Math.floor(elapsed / 60)).padStart(2, '0');
        const ss = String(elapsed % 60).padStart(2, '0');
        if (elTimer) elTimer.textContent = mm + ':' + ss;
    }

    function setStatus(msg, type) {
        if (!elStatus) return;
        elStatus.textContent = msg;
        elStatus.className   = type === 'default' ? 'badge badge-gray'
                             : 'record-status record-status--' + type;
    }

    function showProgress(pct, label) {
        if (!elProgress) return;
        elProgress.style.display = 'block';
        if (elProgressBar)  elProgressBar.style.width  = pct + '%';
        if (elProgressText) elProgressText.textContent = label;
    }

    function hideProgress() {
        if (elProgress) elProgress.style.display = 'none';
    }

    function showReloadBanner() {
        const banner = document.getElementById('reload-banner');
        if (banner) banner.style.display = 'block';
    }

    // -------------------------------------------------------------------------
    // Boot
    // -------------------------------------------------------------------------

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
