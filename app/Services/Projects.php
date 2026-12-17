<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Projects
{
    public static function create(Organization $organization, array $data, ?User $owner = null): Project
    {
        return DB::transaction(function () use ($organization, $data, $owner) {
            $project = Project::create($data + ['organization_id' => $organization->id]);
            $project->boards()->create(['name' => __('Ideen und Wünsche'), 'slug' => 'ideas', 'position' => 0]);
            $project->boards()->create(['name' => __('Fehlerberichte'), 'slug' => 'bugs', 'position' => 1]);
            foreach ([
                [__('Neu'), '#64748b', ['is_default' => true]], [__('Wird geprüft'), '#0ea5e9', []], [__('Geplant'), '#8b5cf6', []],
                [__('In Entwicklung'), '#f59e0b', []], [__('In Bearbeitung'), '#f97316', []],
                [__('Abgeschlossen'), '#22c55e', ['is_closed' => true, 'is_done' => true]],
                [__('Abgelehnt'), '#ef4444', ['is_closed' => true]], [__('Zurückgestellt'), '#94a3b8', []],
            ] as $i => [$name, $color, $flags]) {
                $project->statuses()->create(['name' => $name, 'color' => $color, 'position' => $i] + $flags);
            }
            foreach ([[__('Oberfläche'), '#8b5cf6'], [__('Funktion'), '#0ea5e9'], [__('Leistung'), '#f59e0b'], [__('Sicherheit'), '#ef4444']] as $i => [$name, $color]) {
                $project->categories()->create(['name' => $name, 'color' => $color, 'position' => $i]);
            }
            foreach ([[__('Geplant'), '#8b5cf6'], [__('In Entwicklung'), '#f59e0b'], [__('In Prüfung'), '#0ea5e9'], [__('Abgeschlossen'), '#22c55e']] as $i => [$name, $color]) {
                $project->roadmapColumns()->create(['name' => $name, 'color' => $color, 'position' => $i]);
            }
            if ($owner) {
                $project->members()->create(['user_id' => $owner->id, 'role' => 'admin']);
            }

            return $project;
        });
    }
}
