/* VylarisFeedback Widget-Lader. Bindet Portalansichten als iframe ein. */
(function () {
    'use strict';
    var script = document.currentScript;
    if (!script) return;
    var d = script.dataset;
    if (!/^[a-z0-9_-]+$/i.test(d.project || '')) return;
    var base = script.src.replace(/\/widget\.js.*$/, '');
    var kind = d.widget || 'button';
    var view = kind === 'button' ? (d.view || 'feedback') : kind;
    if (['feedback', 'roadmap', 'changelog'].indexOf(view) < 0) view = 'feedback';

    var query = [];
    ['lang', 'theme', 'color', 'projects'].forEach(function (key) {
        if (d[key]) query.push(key + '=' + encodeURIComponent(d[key]));
    });
    var url = base + '/embed/' + d.project + '/' + view + (query.length ? '?' + query.join('&') : '');

    function frame(height) {
        var f = document.createElement('iframe');
        f.src = url;
        f.title = d.label || 'Feedback';
        f.loading = 'lazy';
        f.style.cssText = 'width:100%;border:0;border-radius:16px;height:' + height;
        return f;
    }

    function mount() {
        if (kind !== 'button') {
            var target = d.target && document.querySelector(d.target);
            (target || script.parentNode).appendChild(frame((parseInt(d.height, 10) || 600) + 'px'));
            return;
        }
        var color = /^#[0-9a-f]{3,8}$/i.test(d.color || '') ? d.color : '#6366f1';
        var side = d.position === 'bottom-left' ? 'left' : 'right';
        var button = document.createElement('button');
        button.type = 'button';
        button.textContent = d.label || 'Feedback';
        button.setAttribute('aria-expanded', 'false');
        button.style.cssText = 'position:fixed;bottom:20px;' + side + ':20px;z-index:2147483000;border:0;border-radius:999px;padding:12px 20px;font:600 14px system-ui,sans-serif;color:#fff;cursor:pointer;box-shadow:0 8px 30px rgba(0,0,0,.25);background:' + color;
        var panel = null;
        function toggle(open) {
            if (open && !panel) {
                panel = document.createElement('div');
                panel.style.cssText = 'position:fixed;bottom:76px;' + side + ':12px;z-index:2147483000;width:min(420px,calc(100vw - 24px));height:min(640px,calc(100vh - 100px));box-shadow:0 20px 60px rgba(0,0,0,.35);border-radius:16px;overflow:hidden;background:transparent';
                panel.appendChild(frame('100%'));
                document.body.appendChild(panel);
            }
            if (panel) panel.style.display = open ? 'block' : 'none';
            button.setAttribute('aria-expanded', String(open));
        }
        button.addEventListener('click', function () { toggle(button.getAttribute('aria-expanded') !== 'true'); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggle(false); });
        document.body.appendChild(button);
    }

    if (document.body) mount(); else document.addEventListener('DOMContentLoaded', mount);
})();
