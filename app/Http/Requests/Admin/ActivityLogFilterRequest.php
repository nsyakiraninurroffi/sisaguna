<?php

namespace App\Http\Requests\Admin;

use App\Models\ActivityLog;
use Illuminate\Foundation\Http\FormRequest;

class ActivityLogFilterRequest extends FormRequest
{
    /**
     * Memastikan hanya admin yang diizinkan melihat log aktivitas.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewAny', ActivityLog::class);
    }

    /**
     * Aturan validasi filter aksi pada halaman log aktivitas.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'action' => ['nullable', 'string', 'max:50'],
        ];
    }
}
