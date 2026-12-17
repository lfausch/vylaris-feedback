<x-admin :title="__('Konfiguration')">
    @php $s = fn ($k) => \App\Support\Settings::get($k); @endphp
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.system.settings.save', 'general') }}" class="card pad mb-5">
        @csrf @method('put')<h2 class="h2 mb-3">{{ __('Allgemein und Branding') }}</h2>
        <x-field name="app__name" :label="__('Name der Plattform')" :value="$s('app.name')" required />
        <x-field name="app__accent" type="color" :label="__('Akzentfarbe')" :value="$s('app.accent')" class="h-10" />
        <x-field name="logo" type="file" :label="__('Logo')" accept="image/png,image/jpeg,image/gif,image/webp" />
        @if($s('app.logo'))<label class="check mb-4"><input type="checkbox" name="remove_logo" value="1">{{ __('Logo entfernen') }}</label>@endif
        <x-field name="app__default_locale" :label="__('Standardsprache')" :value="$s('app.default_locale')" :options="$locales" />
        <x-field name="app__imprint_url" type="url" :label="__('Link zum Impressum')" :value="$s('app.imprint_url')" />
        <x-field name="app__privacy_url" type="url" :label="__('Link zur Datenschutzerklärung')" :value="$s('app.privacy_url')" />
        <label class="check mb-2"><input type="checkbox" name="app__show_vylaris_branding" value="1" @checked($s('app.show_vylaris_branding') === '1')>{{ __('Hinweis «Powered by» anzeigen') }}</label>
        <label class="check mb-2"><input type="checkbox" name="app__registration" value="1" @checked($s('app.registration') === '1')>{{ __('Neue Konten per Anmeldelink erlauben') }}</label>
        <label class="check mb-4"><input type="checkbox" name="webhooks__allow_private" value="1" @checked($s('webhooks.allow_private') === '1')>{{ __('Webhooks in private Netze erlauben') }}</label>
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    <form method="post" action="{{ route('admin.system.settings.save', 'uploads') }}" class="card pad mb-5">
        @csrf @method('put')<h2 class="h2 mb-3">{{ __('Dateiuploads') }}</h2>
        <x-field name="upload__extensions" :label="__('Erlaubte Endungen')" :value="$s('upload.extensions')" :hint="__('Möglich: :types', ['types' => implode(', ', $types)])" required />
        <x-field name="upload__max_kb" type="number" :label="__('Maximale Grösse in KB')" :value="$s('upload.max_kb')" required />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    <form method="post" action="{{ route('admin.system.settings.save', 'mail') }}" class="card pad mb-2">
        @csrf @method('put')<h2 class="h2 mb-3">{{ __('E-Mail (SMTP)') }}</h2>
        <div class="grid gap-x-3 sm:grid-cols-3">
            <x-field name="mail__host" :label="__('Server')" :value="$s('mail.host')" />
            <x-field name="mail__port" type="number" :label="__('Port')" :value="$s('mail.port') ?? 587" />
            <x-field name="mail__encryption" :label="__('Verschlüsselung')" :value="$s('mail.encryption') ?? 'tls'" :options="['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS']" />
        </div>
        <x-field name="mail__username" :label="__('Benutzer')" :value="$s('mail.username')" autocomplete="off" />
        <x-field name="mail__password" type="password" :label="__('Passwort')" autocomplete="new-password" :hint="__('Leer lassen, um es zu behalten.')" />
        <x-field name="mail__from" type="email" :label="__('Absenderadresse')" :value="$s('mail.from')" />
        <x-field name="mail__intro" type="textarea" rows="2" :label="__('E-Mail-Vorlage: Einleitung')" :value="$s('mail.intro')" />
        <x-field name="mail__footer" type="textarea" rows="2" :label="__('E-Mail-Vorlage: Fusszeile')" :value="$s('mail.footer')" />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    <form method="post" action="{{ route('admin.system.mail.test') }}" class="mb-5">@csrf<button class="btn">{{ __('Testnachricht an mich senden') }}</button></form>
    <form method="post" action="{{ route('admin.system.settings.save', 'oidc') }}" class="card pad mb-5">
        @csrf @method('put')<h2 class="h2 mb-3">{{ __('Single Sign-on (VylarisAuth / OpenID Connect)') }}</h2>
        <label class="check mb-3"><input type="checkbox" name="oidc__enabled" value="1" @checked($s('oidc.enabled') === '1')>{{ __('Aktiviert') }}</label>
        <x-field name="oidc__issuer" type="url" :label="__('Issuer-URL')" :value="$s('oidc.issuer')" />
        <x-field name="oidc__client_id" :label="__('Client-ID')" :value="$s('oidc.client_id')" autocomplete="off" />
        <x-field name="oidc__client_secret" type="password" :label="__('Client-Secret')" autocomplete="new-password" :hint="__('Leer lassen, um es zu behalten.')" />
        <x-field name="oidc__label" :label="__('Beschriftung des Anbieters')" :value="$s('oidc.label')" />
        <p class="hint mb-3">{{ __('Redirect-URI') }}: <code>{{ route('oidc.callback') }}</code></p>
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    <form method="post" action="{{ route('admin.system.settings.save', 'privacy') }}" class="card pad">
        @csrf @method('put')<h2 class="h2 mb-3">{{ __('Aufbewahrung (Tage)') }}</h2>
        <div class="grid gap-x-3 sm:grid-cols-3">
            <x-field name="retention__audit_days" type="number" :label="__('Audit-Log')" :value="$s('retention.audit_days')" />
            <x-field name="retention__delivery_days" type="number" :label="__('Webhook-Protokoll')" :value="$s('retention.delivery_days')" />
            <x-field name="retention__notification_days" type="number" :label="__('Benachrichtigungen')" :value="$s('retention.notification_days')" />
        </div>
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
</x-admin>
