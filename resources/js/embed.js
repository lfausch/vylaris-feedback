import Alpine from 'alpinejs';

Alpine.data('widget', () => ({
    view: 'list', items: [], detail: null, q: '', loading: false, message: '', email: '', code: '', codeSent: false, token: '',

    init() {
        try { this.token = sessionStorage.getItem('vf-token-' + this.$el.dataset.base) || ''; } catch (e) { /* Speicher gesperrt */ }
        this.load();
    },

    async api(path, body) {
        const headers = { Accept: 'application/json' };
        if (body) headers['Content-Type'] = 'application/json';
        if (this.token) headers.Authorization = 'Bearer ' + this.token;
        const res = await fetch(this.$root.dataset.base + '/api' + path, { method: body ? 'POST' : 'GET', headers, body: body ? JSON.stringify(body) : undefined, credentials: 'omit' });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) { this.setToken(''); this.view = 'login'; throw new Error('auth'); }
        if (!res.ok) { this.message = Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? this.$root.dataset.error; throw new Error('failed'); }
        return data;
    },

    setToken(value) {
        this.token = value;
        try { sessionStorage.setItem('vf-token-' + this.$root.dataset.base, value); } catch (e) { /* bleibt nur im Speicher */ }
    },

    async load() {
        this.loading = true;
        try { this.items = (await this.api('/items?q=' + encodeURIComponent(this.q))).items; } catch (e) { /* Meldung gesetzt */ } finally { this.loading = false; }
    },

    async open(number) {
        try { this.detail = await this.api('/items/' + number); this.view = 'detail'; } catch (e) { /* Meldung gesetzt */ }
    },

    async vote(item) {
        this.message = '';
        if (!this.token && !this.$root.dataset.anonymous) { this.view = 'login'; return; }
        try {
            const res = await this.api('/items/' + item.number + '/vote', {});
            item.voted = res.voted;
            item.votes = res.count;
        } catch (e) { /* Meldung gesetzt */ }
    },

    compose() {
        this.message = '';
        this.view = !this.token && !this.$root.dataset.guest ? 'login' : 'new';
    },

    async submit(form) {
        this.loading = true;
        this.message = '';
        try {
            const res = await this.api('/items', Object.fromEntries(new FormData(form)));
            form.reset();
            this.message = res.approved ? this.$root.dataset.thanks : this.$root.dataset.review;
            this.view = 'list';
            await this.load();
        } catch (e) { /* Meldung gesetzt */ } finally { this.loading = false; }
    },

    async requestCode() {
        this.message = '';
        try { await this.api('/login', { email: this.email }); this.codeSent = true; } catch (e) { /* Meldung gesetzt */ }
    },

    async verify() {
        this.message = '';
        try {
            const res = await this.api('/verify', { email: this.email, code: this.code });
            this.setToken(res.token);
            this.codeSent = false;
            this.code = '';
            this.view = 'list';
            await this.load();
        } catch (e) { /* Meldung gesetzt */ }
    },
}));

Alpine.start();
