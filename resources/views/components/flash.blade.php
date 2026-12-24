@if(session('status'))
    <div class="toasts" id="toasts" aria-live="polite"><div class="toast" data-type="success"><i class="bx bx-check-circle mt-0.5 text-xl" aria-hidden="true"></i><span class="min-w-0 flex-1 break-words">{{ session('status') }}</span></div></div>
@endif
@if(session('secret'))
    <div class="card pad mb-5 border-amber-500/50" role="status">
        <p class="h2">{{ __('Geheimnis jetzt kopieren – es wird nur einmal angezeigt.') }}</p>
        <div class="mt-2 flex items-start gap-2"><code class="block min-w-0 flex-1 rounded-lg bg-raised p-3 text-sm break-all select-all">{{ session('secret') }}</code><button type="button" class="btn btn-sm" data-copy-code><i class="bx bx-copy" aria-hidden="true"></i>{{ __('Kopieren') }}</button></div>
    </div>
@endif
@if($errors->any())
    <div class="card pad mb-5 border-red-500/50" role="alert">
        <p class="h2 flex items-center gap-2"><i class="bx bx-error-circle text-red-500" aria-hidden="true"></i>{{ $errors->has('send') ? __('Das hat nicht geklappt.') : __('Bitte prüfe deine Eingaben.') }}</p>
        <ul class="mt-1 list-disc pl-6 text-sm break-words">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
