@if(session('status'))
    <div class="card pad mb-5 flex items-center gap-3 border-emerald-500/40" role="status" x-data="{ open: true }" x-show="open"><i class="bx bx-check-circle text-xl text-emerald-500"></i><span class="flex-1">{{ session('status') }}</span><button type="button" class="cursor-pointer text-muted hover:text-text" @click="open = false" aria-label="{{ __('Schliessen') }}"><i class="bx bx-x text-xl"></i></button></div>
@endif
@if(session('secret'))
    <div class="card pad mb-5 border-amber-500/50" role="status">
        <p class="h2">{{ __('Geheimnis jetzt kopieren – es wird nur einmal angezeigt.') }}</p>
        <code class="mt-2 block rounded-lg bg-raised p-3 text-sm break-all select-all">{{ session('secret') }}</code>
    </div>
@endif
@if($errors->any())
    <div class="card pad mb-5 border-red-500/50" role="alert">
        <p class="h2 flex items-center gap-2"><i class="bx bx-error-circle text-red-500"></i>{{ $errors->has('send') ? __('Das hat nicht geklappt.') : __('Bitte prüfe deine Eingaben.') }}</p>
        <ul class="mt-1 list-disc pl-6 text-sm break-words">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
