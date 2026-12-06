<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Support\Facades\Auth;

trait ResolvesMasterSuratContext
{
    /**
     * Master surat (Template & Jenis Surat) hanya dikelola penuh oleh Staf Desa.
     */
    protected function isMasterSuratReadOnly(): bool
    {
        return Auth::user()?->role !== 'staf_desa';
    }

    protected function masterSuratRoutePrefix(string $resource): string
    {
        $rolePrefix = match (Auth::user()?->role) {
            'staf_desa'   => 'staf',
            'kepala_desa' => 'kades',
            default       => 'admin',
        };

        return "{$rolePrefix}.{$resource}";
    }

    protected function abortIfMasterSuratReadOnly(): void
    {
        if ($this->isMasterSuratReadOnly()) {
            abort(403, 'Pengelolaan master surat hanya dapat dilakukan oleh Staf Desa.');
        }
    }
}
