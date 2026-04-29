/**
 * Maya — Audio Recorder
 *
 * Records audio via MediaRecorder, sends it to the server when stopped.
 * Uses a WaveSurfer.js waveform for visual playback.
 *
 * Depends on:
 *   - WaveSurfer.js loaded via CDN in corrections/show.php
 *   - CORRECTION_ID global set by the host page
 *   - CSRF_TOKEN   global set by the host page
 */

(function () {
    'use strict';

    const uploadUrl = '/api/corrections/' + CORRECTION_ID + '/upload';
    const progressUrl = '/api/corrections/' + CORRECTION_ID + '/progress';

    let mediaRecorder = null;
    let audioChunks   = [];
    let wavesurfer    = null;
    let recording     = false;
    let startTime     = null;
    let timerInterval = null;

    // -------------------------------------------------------------------------
    // UI references (set by init)
    // -------------------------------------------------------------------------
    let elBtn, elStatus, elTimer, elWave, elProgress, elProgressBar, elProgressText, elSegmentList;

    // -------------------------------------------------------------------------
    // Init
    // -------------------------------------------------------------------------

    function init() {
        elBtn          = document.getElementById('record-btn');
        elStatus       = document.getElementById('record-status');
        elTimer        = document.getElementById('record-timer');
        elWave         = document.getElementById('waveform');
        elProgress     = document.getElementById('upload-progress');
        elProgressBar  = document.getElementById('upload-progress-bar');
        elProgressText = document.getElementById('upload-progress-text');
        elSegmentList  = document.getElementById('segment-list');

        if (!elBtn || !elWave) return;

        if (typeof WaveSurfer !== 'undefined') {
            wavesurfer = WaveSurfer.create({
                container: elWave,
                waveColor: '#6366f1',
                progressColor: '#4338ca',
                height: 80,
                barWidth: 2,
                barGap: 1,
                responsive: true,
                normalize: true,
            });
        }

        elBtn.addEventListener('click', toggleRecording);

        document.querySelectorAll('.delete-segment-btn').forEach(btn => {
            btn.addEventListener('click', deleteSegment);
        });

        initAnalyzeBtn();
    }

    // -------------------------------------------------------------------------
    // Recording
    // -------------------------------------------------------------------------

    async function toggleRecording() {
        if (recording) {
            stopRecording();
        } else {
            await startRecording();
        }
    }

    async function startRecording() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showError('L\'accès au microphone nécessite une connexion sécurisée (HTTPS ou localhost). Veuillez accéder à l\'application via http://localhost et non via une IP ou un hostname personnalisé.');
            return;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            audioChunks  = [];

            const options = getSupportedMimeType();
            mediaRecorder = options
                ? new MediaRecorder(stream, { mimeType: options })
                : new MediaRecorder(stream);

            mediaRecorder.addEventListener('dataavailable', e => {
                if (e.data.size > 0) audioChunks.push(e.data);
            });

            mediaRecorder.addEventListener('stop', () => {
                stream.getTracks().forEach(t => t.stop());
                onRecordingComplete();
            });

            mediaRecorder.start(1000); // collect in 1s chunks
            recording  = true;
            startTime  = Date.now();
            timerInterval = setInterval(updateTimer, 500);

            elBtn.textContent  = '⏹ Arrêter';
            elBtn.className    = 'btn btn-danger';
            setStatus('Enregistrement en cours…', 'recording');

        } catch (err) {
            if (err.name === 'NotAllowedError') {
                setStatus('Microphone refusé. Autorisez l\'accès et réessayez.', 'error');
            } else {
                setStatus('Erreur microphone : ' + err.message, 'error');
            }
        }
    }

    function stopRecording() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
        }
        recording = false;
        clearInterval(timerInterval);
        elBtn.textContent = '🎙 Enregistrer';
        elBtn.className   = 'btn btn-primary';
        setStatus('Traitement…', 'loading');
    }

    async function onRecordingComplete() {
        const mimeType = mediaRecorder.mimeType || 'audio/webm';
        const blob     = new Blob(audioChunks, { type: mimeType });
        const duration = (Date.now() - startTime) / 1000;

        // Preview in WaveSurfer
        if (wavesurfer) {
            wavesurfer.loadBlob(blob);
        }

        await uploadBlob(blob, mimeType, duration);
    }

    // -------------------------------------------------------------------------
    // Upload
    // -------------------------------------------------------------------------

    async function uploadBlob(blob, mimeType, duration) {
        showProgress(0, 'Envoi…');

        const ext      = mimeType.includes('ogg') ? 'ogg' : mimeType.includes('wav') ? 'wav' : 'webm';
        const fileName = 'recording.' + ext;

        const formData = new FormData();
        formData.append('audio', blob, fileName);
        formData.append('duration', duration.toFixed(2));
        formData.append('_csrf', CSRF_TOKEN);

        try {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', uploadUrl);

            xhr.upload.addEventListener('progress', e => {
                if (e.lengthComputable) {
                    const pct = Math.round((e.loaded / e.total) * 100);
                    showProgress(pct, `Envoi ${pct}%…`);
                }
            });

            xhr.addEventListener('load', () => {
                if (xhr.status === 200) {
                    const data = JSON.parse(xhr.responseText);
                    showProgress(100, 'Envoyé !');
                    setStatus('Audio enregistré. Cliquez sur « Analyser avec l\'IA » pour lancer l\'analyse.', 'success');
                    addSegmentRow(data);
                    showAnalyzeBtn();
                } else {
                    let msg = 'Erreur envoi';
                    try { msg = JSON.parse(xhr.responseText).error || msg; } catch (_) {}
                    setStatus('Erreur : ' + msg, 'error');
                    hideProgress();
                }
            });

            xhr.addEventListener('error', () => {
                setStatus('Erreur réseau lors de l\'envoi.', 'error');
                hideProgress();
            });

            xhr.send(formData);

        } catch (err) {
            setStatus('Erreur : ' + err.message, 'error');
            hideProgress();
        }
    }

    // -------------------------------------------------------------------------
    // Analyze button
    // -------------------------------------------------------------------------

    function showAnalyzeBtn() {
        const section = document.getElementById('analyze-section');
        if (section) section.style.display = '';
    }

    function initAnalyzeBtn() {
        const btn = document.getElementById('analyze-btn');
        if (!btn) return;
        btn.addEventListener('click', async () => {
            btn.disabled = true;
            btn.textContent = '⏳ Lancement…';
            const statusEl = document.getElementById('analyze-status');
            try {
                const resp = await fetch('/api/corrections/' + CORRECTION_ID + '/analyze', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: '_csrf=' + encodeURIComponent(CSRF_TOKEN),
                });
                const data = await resp.json();
                if (resp.ok && data.ok) {
                    btn.textContent = '⏳ Analyse en cours…';
                    if (statusEl) statusEl.textContent = '';
                    pollProgress();
                } else {
                    btn.disabled = false;
                    btn.textContent = '🤖 Analyser avec l\'IA';
                    if (statusEl) statusEl.textContent = 'Erreur : ' + (data.error || 'inconnue');
                }
            } catch (e) {
                btn.disabled = false;
                btn.textContent = '🤖 Analyser avec l\'IA';
                if (statusEl) statusEl.textContent = 'Erreur réseau.';
            }
        });
    }

    // -------------------------------------------------------------------------
    // SSE progress
    // -------------------------------------------------------------------------

    function pollProgress() {
        const es = new EventSource(progressUrl);

        es.addEventListener('message', e => {
            const data = JSON.parse(e.data);
            const analyzeBtn = document.getElementById('analyze-btn');
            const analyzeStatus = document.getElementById('analyze-status');

            if (data.status === 'completed') {
                setStatus('✅ Transcription et analyse IA terminées. Rechargez pour voir les résultats.', 'success');
                if (analyzeBtn) analyzeBtn.textContent = '✅ Terminé — rechargez la page';
                showReloadBanner();
                es.close();
            } else if (data.status === 'failed') {
                setStatus('⚠ L\'analyse IA a échoué : ' + (data.error || 'erreur inconnue'), 'error');
                if (analyzeBtn) { analyzeBtn.disabled = false; analyzeBtn.textContent = '🤖 Réessayer'; }
                if (analyzeStatus) analyzeStatus.textContent = data.error || 'Erreur inconnue';
                es.close();
            } else if (data.status === 'running') {
                setStatus(`⏳ Analyse IA en cours (${data.progress || 0}%)…`, 'loading');
                if (analyzeBtn) analyzeBtn.textContent = `⏳ En cours (${data.progress || 0}%)…`;
            }
        });

        es.addEventListener('error', () => { es.close(); });
    }

    // -------------------------------------------------------------------------
    // Delete segment
    // -------------------------------------------------------------------------

    async function deleteSegment(e) {
        const btn       = e.currentTarget;
        const segmentId = btn.dataset.segmentId;
        if (!confirm('Supprimer cette prise audio ?')) return;

        const resp = await fetch(
            '/api/corrections/' + CORRECTION_ID + '/segments/' + segmentId,
            {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_csrf=' + encodeURIComponent(CSRF_TOKEN),
            }
        );

        if (resp.ok) {
            btn.closest('.segment-row')?.remove();
        } else {
            alert('Impossible de supprimer la prise audio.');
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    function getSupportedMimeType() {
        const types = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/ogg'];
        return types.find(t => MediaRecorder.isTypeSupported(t)) || null;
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
        elStatus.className   = 'record-status record-status--' + type;
    }

    function showProgress(pct, label) {
        if (!elProgress) return;
        elProgress.style.display = 'block';
        if (elProgressBar)  elProgressBar.style.width = pct + '%';
        if (elProgressText) elProgressText.textContent = label;
    }

    function hideProgress() {
        if (elProgress) elProgress.style.display = 'none';
    }

    function addSegmentRow(data) {
        if (!elSegmentList) return;
        const row = document.createElement('div');
        row.className = 'segment-row';
        row.innerHTML = `
            <audio controls preload="metadata" style="flex:1">
                <source src="${escHtml(data.url)}">
            </audio>
            <button class="btn btn-danger btn-sm delete-segment-btn"
                    data-segment-id="${escHtml(data.segment_id)}">🗑</button>
        `;
        row.querySelector('.delete-segment-btn').addEventListener('click', deleteSegment);
        elSegmentList.appendChild(row);
    }

    function showReloadBanner() {
        const banner = document.getElementById('reload-banner');
        if (banner) banner.style.display = 'block';
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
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
