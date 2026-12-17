@props(['status'])
<span class="badge"><span class="dot" style="background: {{ ['draft' => '#94a3b8', 'active' => '#10b981', 'closed' => '#f59e0b'][$status] }}"></span>{{ ['draft' => __('Entwurf'), 'active' => __('Aktiv'), 'closed' => __('Abgeschlossen')][$status] }}</span>
