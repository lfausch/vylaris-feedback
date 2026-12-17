/* Vor dem ersten Rendern, damit nichts aufblitzt. Standard: Systemeinstellung. */
(function () {
    var media = window.matchMedia('(prefers-color-scheme: dark)');
    var get = function () { try { return localStorage.getItem('vf-theme') || 'system'; } catch (e) { return 'system'; } };
    var current = get();
    var apply = function () { document.documentElement.classList.toggle('dark', current === 'dark' || (current === 'system' && media.matches)); };
    window.vfTheme = { get: function () { return current; }, set: function (v) { current = v; try { localStorage.setItem('vf-theme', v); } catch (e) {} apply(); } };
    media.addEventListener('change', apply);
    apply();
})();
