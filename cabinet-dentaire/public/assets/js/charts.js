/*
 * Mini bibliothèque de graphiques en JavaScript natif (API Canvas 2D), sans dépendance.
 * Charts.doughnut(canvas, items) / Charts.bar(canvas, items, options) / Charts.hbar(canvas, items, options)
 * où items = [{ label: 'Texte', value: 12, color: '#2b7de9' }, ...]
 */
var Charts = (function () {
    'use strict';

    var FONT = '13px "Segoe UI", system-ui, sans-serif';
    var INK = '#1f2937';
    var MUTED = '#5b6678';
    var GRID = '#e5e9f0';
    var PALETTE = ['#2b7de9', '#16a34a', '#d97706', '#7e22ce', '#0f766e', '#dc2626'];

    /** Prépare le canvas (netteté sur écrans haute densité) et renvoie le contexte + dimensions CSS. */
    function setup(canvas) {
        var ratio = window.devicePixelRatio || 1;
        var width = canvas.parentElement.clientWidth;
        var height = parseInt(canvas.getAttribute('height'), 10) || 260;
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        var ctx = canvas.getContext('2d');
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);
        ctx.font = FONT;
        return { ctx: ctx, width: width, height: height };
    }

    function empty(s, message) {
        s.ctx.fillStyle = MUTED;
        s.ctx.textAlign = 'center';
        s.ctx.fillText(message || 'Aucune donnée', s.width / 2, s.height / 2);
    }

    function niceMax(value) {
        if (value <= 0) { return 1; }
        var power = Math.pow(10, Math.floor(Math.log10(value)));
        var n = value / power;
        return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * power;
    }

    function compact(n) {
        if (n >= 1000000) { return (n / 1000000).toFixed(1).replace('.0', '') + ' M'; }
        if (n >= 1000) { return (n / 1000).toFixed(n % 1000 === 0 ? 0 : 1) + ' k'; }
        return String(n);
    }

    function fit(ctx, text, maxWidth) {
        if (ctx.measureText(text).width <= maxWidth) { return text; }
        while (text.length > 1 && ctx.measureText(text + '…').width > maxWidth) { text = text.slice(0, -1); }
        return text + '…';
    }

    function doughnut(canvas, items) {
        var s = setup(canvas);
        var total = items.reduce(function (sum, i) { return sum + i.value; }, 0);
        if (total === 0) { return empty(s); }

        var radius = Math.min(s.width * 0.5, s.height) / 2 - 10;
        var cx = Math.min(radius + 20, s.width / 2);
        var cy = s.height / 2;
        var angle = -Math.PI / 2;
        items.forEach(function (item) {
            if (item.value === 0) { return; }
            var slice = (item.value / total) * Math.PI * 2;
            s.ctx.beginPath();
            s.ctx.arc(cx, cy, radius, angle, angle + slice);
            s.ctx.arc(cx, cy, radius * 0.6, angle + slice, angle, true);
            s.ctx.closePath();
            s.ctx.fillStyle = item.color;
            s.ctx.fill();
            angle += slice;
        });
        s.ctx.fillStyle = INK;
        s.ctx.textAlign = 'center';
        s.ctx.font = 'bold 22px "Segoe UI", system-ui, sans-serif';
        s.ctx.fillText(String(total), cx, cy + 4);
        s.ctx.font = FONT;
        s.ctx.fillStyle = MUTED;
        s.ctx.fillText('rendez-vous', cx, cy + 22);

        // Légende
        var lx = cx + radius + 24;
        var ly = cy - (items.length * 26) / 2 + 13;
        s.ctx.textAlign = 'left';
        items.forEach(function (item, index) {
            s.ctx.fillStyle = item.color;
            s.ctx.fillRect(lx, ly + index * 26 - 9, 12, 12);
            s.ctx.fillStyle = INK;
            s.ctx.fillText(item.label + ' : ' + item.value, lx + 20, ly + index * 26 + 2);
        });
    }

    function bar(canvas, items, options) {
        options = options || {};
        var format = options.format || compact;
        var s = setup(canvas);
        var max = niceMax(Math.max.apply(null, items.map(function (i) { return i.value; }).concat([0])));
        if (!items.length || max === 1 && items.every(function (i) { return i.value === 0; })) {
            return empty(s);
        }
        var left = 52, right = 10, top = 14, bottom = 30;
        var plotW = s.width - left - right, plotH = s.height - top - bottom;

        s.ctx.textAlign = 'right';
        for (var g = 0; g <= 4; g++) {
            var y = top + plotH - (plotH * g) / 4;
            s.ctx.strokeStyle = GRID;
            s.ctx.beginPath(); s.ctx.moveTo(left, y); s.ctx.lineTo(s.width - right, y); s.ctx.stroke();
            s.ctx.fillStyle = MUTED;
            s.ctx.fillText(format((max * g) / 4), left - 8, y + 4);
        }
        var slot = plotW / items.length;
        var barW = Math.min(46, slot * 0.6);
        items.forEach(function (item, index) {
            var h = (item.value / max) * plotH;
            var x = left + slot * index + (slot - barW) / 2;
            s.ctx.fillStyle = item.color || PALETTE[0];
            s.ctx.fillRect(x, top + plotH - h, barW, h);
            s.ctx.fillStyle = MUTED;
            s.ctx.textAlign = 'center';
            s.ctx.fillText(fit(s.ctx, item.label, slot - 4), x + barW / 2, s.height - 10);
            if (item.value > 0) {
                s.ctx.fillStyle = INK;
                s.ctx.fillText(format(item.value), x + barW / 2, top + plotH - h - 5);
            }
        });
    }

    function hbar(canvas, items, options) {
        options = options || {};
        var s = setup(canvas);
        var max = niceMax(Math.max.apply(null, items.map(function (i) { return i.value; }).concat([0])));
        if (!items.length || items.every(function (i) { return i.value === 0; })) { return empty(s); }
        var labelW = Math.min(150, s.width * 0.38), right = 40, top = 10;
        var rowH = Math.min(40, (s.height - top) / items.length);
        items.forEach(function (item, index) {
            var y = top + index * rowH;
            var w = (item.value / max) * (s.width - labelW - right);
            s.ctx.fillStyle = INK;
            s.ctx.textAlign = 'left';
            s.ctx.fillText(fit(s.ctx, item.label, labelW - 10), 0, y + rowH / 2 + 4);
            s.ctx.fillStyle = item.color || PALETTE[index % PALETTE.length];
            s.ctx.fillRect(labelW, y + 6, Math.max(w, 2), rowH - 12);
            s.ctx.fillStyle = MUTED;
            s.ctx.fillText(String(item.value), labelW + Math.max(w, 2) + 8, y + rowH / 2 + 4);
        });
    }

    return { doughnut: doughnut, bar: bar, hbar: hbar, palette: PALETTE, compact: compact };
})();
