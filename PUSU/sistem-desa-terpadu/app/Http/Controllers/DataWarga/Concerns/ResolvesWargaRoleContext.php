<?php

namespace App\Http\Controllers\DataWarga\Concerns;

use Illuminate\Support\Facades\Auth;

trait ResolvesWargaRoleContext
{
    /**
     * Hanya Staf Desa yang diizinkan mengelola Data Warga; role lain bersifat read-only.
     */
    protected function isWargaReadOnly(): bool
    {
        return Auth::user()?->role !== 'staf_desa';
    }

    protected function wargaRoutePrefix(): string
    {
        return Auth::user()?->role === 'staf_desa' ? 'staf.warga' : 'admin.warga';
    }

    protected function abortIfWargaReadOnly(): void
    {
        if ($this->isWargaReadOnly()) {
            abort(403, 'Pengelolaan Data Warga hanya dapat dilakukan oleh Staf Desa.');
        }
    }
}
