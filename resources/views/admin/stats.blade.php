<x-admin :title="__('Statistiken')" :project="$project">
    <form method="get" class="card pad mb-4 grid items-end gap-x-3 sm:grid-cols-5">
        <x-field name="days" :label="__('Zeitraum')" :value="$days" :options="[7 => __('7 Tage'), 30 => __('30 Tage'), 90 => __('90 Tage'), 365 => __('1 Jahr')]" />
        <x-field name="scope" :label="__('Projekt')" :value="$all ? 'all' : ''" :options="['' => $project->name, 'all' => __('Alle der Organisation')]" />
        <x-field name="category" :label="__('Kategorie')" :value="request('category')" :options="['' => __('Alle')] + $project->categories->pluck('name', 'id')->all()" />
        <x-field name="status" :label="__('Status')" :value="request('status')" :options="['' => __('Alle')] + $project->statuses->pluck('name', 'id')->all()" />
        <button class="btn mb-4">{{ __('Anwenden') }}</button>
    </form>
    <x-stats :stats="$stats" />
</x-admin>
