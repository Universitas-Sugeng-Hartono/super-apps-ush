<?php

namespace App\Http\Controllers\Admin\FinalProject\Concerns;

use App\Models\User;

trait ScopesByProdi
{
    protected function kaprodiProdi(): ?string
    {
        $role = User::normalizeRole(auth()->user()?->role);
        if ($role !== 'superadmin') {
            return null;
        }

        $prodi = trim((string) auth()->user()?->program_studi);
        return $prodi !== '' ? $prodi : null;
    }

    protected function scopeFinalProjectByProdi($query, ?string $prodiFilter = null)
    {
        $prodi = $this->kaprodiProdi() ?? ($prodiFilter ?: null);
        if (!$prodi) {
            return $query;
        }

        return $query->whereHas('student', fn ($sq) => $sq->where('program_studi', $prodi));
    }

    protected function scopeRelationByProdi($query, ?string $prodiFilter = null)
    {
        $prodi = $this->kaprodiProdi() ?? ($prodiFilter ?: null);
        if (!$prodi) {
            return $query;
        }

        return $query->whereHas('finalProject.student', fn ($sq) => $sq->where('program_studi', $prodi));
    }
}
