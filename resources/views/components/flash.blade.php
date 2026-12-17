@if(session('status'))
    <div class="card pad mb-5 flex items-center gap-3 border-emerald-500/40" role="status"><i class="bx bx-check-circle text-xl text-emerald-500"></i><span>{{ session('status') }}</span></div>
@endif
@if(session('secret'))
    <div class="card pad mb-5 border-amber-500/50" role="status">
        <p class="h2">{{ __('Geheimnis jetzt kopieren – es wird nur einmal angezeigt.') }}</p>
        <code class="mt-2 block rounded-lg bg-raised p-3 text-sm break-all select-all">{{ session('secret') }}</code>
    </div>
@endif
@if($errors->any())
    <div class="card pad mb-5 border-red-500/50" role="alert">
        <p class="h2 flex items-center gap-2"><i class="bx bx-error-circle text-red-500"></i>{{ __('Bitte prüfe deine Eingaben.') }}</p>
        <ul class="mt-1 list-disc pl-6 text-sm">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
