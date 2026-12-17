<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Support\Access;
use Illuminate\Support\Str;

abstract class AdminController extends Controller
{
    protected function need(Project $project, string $permission): void
    {
        abort_unless(Access::can(auth()->user(), $project, $permission), 403);
    }

    protected function userByEmail(string $email): User
    {
        $email = strtolower(trim($email));

        return User::where('email', $email)->first() ?? User::create(['name' => Str::headline(Str::before($email, '@')), 'email' => $email]);
    }

    public static function uniqueSlug(string $model, string $name, array $where = [], ?int $ignore = null): string
    {
        $base = Str::limit(Str::slug($name) ?: 'x', 50, '');
        $slug = $base;
        for ($i = 2; $model::where($where + ['slug' => $slug])->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
