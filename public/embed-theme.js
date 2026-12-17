(function () {
    var wanted = new URLSearchParams(location.search).get('theme') || 'auto';
    var media = window.matchMedia('(prefers-color-scheme: dark)');
    var apply = function () { document.documentElement.classList.toggle('dark', wanted === 'dark' || (wanted === 'auto' && media.matches)); };
    media.addEventListener('change', apply);
    apply();
})();
