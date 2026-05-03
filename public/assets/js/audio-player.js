/**
 * MayaPlayer — custom canvas waveform audio player
 * Uses Web Audio API for waveform decoding, <audio> for playback.
 */
(function (global) {
    'use strict';

    /**
     * @param {HTMLElement} container  - sized container (position:relative set automatically)
     * @param {string}      url        - audio file URL
     */
    function MayaPlayer(container, url) {
        this.container   = container;
        this.url         = url || null;
        this.peaks       = [];
        this._cbs        = {};
        this._hasAudio   = !!url;
        this._placeholder = false;

        this.audio = new Audio();
        this.audio.preload = 'auto';   // preload entire file
        this.audio.crossOrigin = 'anonymous';

        // Canvas
        this._c = document.createElement('canvas');
        this._c.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;display:block;' +
                                 (url ? 'cursor:pointer' : 'cursor:default');
        container.style.position = 'relative';
        container.appendChild(this._c);

        this._bindEvents();
        if (url) {
            this._loadPeaks(url);
            this.audio.src = url;
        } else {
            this._placeholder = true;
            this._drawPlaceholder();
        }
    }

    MayaPlayer.prototype._bindEvents = function () {
        var self = this;

        this.audio.addEventListener('timeupdate', function () { self._draw(); });
        this.audio.addEventListener('ended',      function () { self._draw(); self._fire('finish'); });
        this.audio.addEventListener('play',       function () { self._fire('play');  });
        this.audio.addEventListener('pause',      function () { self._fire('pause'); });

        this._c.addEventListener('click', function (e) {
            if (!self._hasAudio) return;
            var r   = self._c.getBoundingClientRect();
            var pct = (e.clientX - r.left) / r.width;
            if (self.audio.duration) {
                self.audio.currentTime = pct * self.audio.duration;
                self._draw();
            }
        });

        // Resize: redraw
        if (typeof ResizeObserver !== 'undefined') {
            this._ro = new ResizeObserver(function () { self._draw(); });
            this._ro.observe(this.container);
        }
    };

    MayaPlayer.prototype._loadPeaks = function (url) {
        var self = this;
        fetch(url)
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.arrayBuffer();
            })
            .then(function (buf) {
                var ac = new (window.AudioContext || window.webkitAudioContext)();
                return ac.decodeAudioData(buf);
            })
            .then(function (decoded) {
                self._placeholder = false;
                self.peaks = self._extract(decoded, 100);
                self._draw();
            })
            .catch(function () {
                self._placeholder = false;
                // Fallback: sine-shaped bars
                self.peaks = Array.from({ length: 80 }, function (_, i) {
                    return 0.15 + 0.72 * Math.abs(Math.sin(i * 0.38 + 1.2));
                });
                self._draw();
            });
    };

    MayaPlayer.prototype._drawPlaceholder = function () {
        var c   = this._c;
        var par = this.container;
        var w   = par.offsetWidth  || 200;
        var h   = par.offsetHeight || 52;
        c.width  = w;
        c.height = h;
        var ctx = c.getContext('2d');
        ctx.clearRect(0, 0, w, h);
        var n   = 60;
        var tw  = w / n;
        var bw  = Math.max(2, tw * 0.55);
        var mid = h / 2;
        for (var i = 0; i < n; i++) {
            var barH = Math.max(2, (0.12 + 0.22 * Math.abs(Math.sin(i * 0.55))) * mid);
            var x    = i * tw + (tw - bw) / 2;
            ctx.fillStyle = '#d1d5db';
            ctx.beginPath();
            if (ctx.roundRect) { ctx.roundRect(x, mid - barH, bw, barH * 2, Math.min(bw / 2, 3)); }
            else               { ctx.rect(x, mid - barH, bw, barH * 2); }
            ctx.fill();
        }
    };

    MayaPlayer.prototype._extract = function (buf, n) {
        var ch   = buf.getChannelData(0);
        var step = Math.floor(ch.length / n);
        var out  = new Array(n);
        for (var i = 0; i < n; i++) {
            var mx = 0;
            for (var j = 0; j < step; j++) {
                var v = Math.abs(ch[i * step + j] || 0);
                if (v > mx) mx = v;
            }
            out[i] = mx;
        }
        var max = 0;
        for (var k = 0; k < n; k++) { if (out[k] > max) max = out[k]; }
        if (max < 0.0001) max = 1;
        for (var l = 0; l < n; l++) out[l] /= max;
        return out;
    };

    MayaPlayer.prototype._draw = function () {
        var c   = this._c;
        var par = this.container;
        var w   = par.offsetWidth  || 200;
        var h   = par.offsetHeight || 52;
        c.width  = w;
        c.height = h;

        var ctx = c.getContext('2d');
        ctx.clearRect(0, 0, w, h);

        var n = this.peaks.length;
        if (!n) return;

        var pct  = (this.audio.duration && this.audio.duration > 0)
                   ? (this.audio.currentTime / this.audio.duration)
                   : 0;
        var tw   = w / n;
        var bw   = Math.max(2, tw * 0.58);
        var mid  = h / 2;

        for (var i = 0; i < n; i++) {
            var barH   = Math.max(2, this.peaks[i] * mid * 0.82);
            var x      = i * tw + (tw - bw) / 2;
            var played = (i / n) < pct;
            ctx.fillStyle = played ? '#3a7d26' : '#86c96a';
            ctx.beginPath();
            if (ctx.roundRect) {
                ctx.roundRect(x, mid - barH, bw, barH * 2, Math.min(bw / 2, 3));
            } else {
                ctx.rect(x, mid - barH, bw, barH * 2);
            }
            ctx.fill();
        }
    };

    MayaPlayer.prototype.playPause = function () {
        if (!this._hasAudio) return;
        if (this.audio.paused) { this.audio.play(); }
        else                   { this.audio.pause(); }
    };

    /** Load a new audio URL (replaces placeholder or previous audio) */
    MayaPlayer.prototype.loadUrl = function (url) {
        this.url       = url;
        this._hasAudio = true;
        this._placeholder = false;
        this._c.style.cursor = 'pointer';
        this.audio.src = url;
        this._loadPeaks(url);
    };

    MayaPlayer.prototype.on = function (ev, cb) {
        if (!this._cbs[ev]) this._cbs[ev] = [];
        this._cbs[ev].push(cb);
    };

    MayaPlayer.prototype._fire = function (ev) {
        var list = this._cbs[ev] || [];
        for (var i = 0; i < list.length; i++) list[i]();
    };

    MayaPlayer.prototype.destroy = function () {
        this.audio.pause();
        this.audio.src = '';
        if (this._ro) this._ro.disconnect();
        if (this._c.parentNode) this._c.parentNode.removeChild(this._c);
    };

    Object.defineProperty(MayaPlayer.prototype, 'paused', {
        get: function () { return this.audio.paused; }
    });

    global.MayaPlayer = MayaPlayer;
})(window);
