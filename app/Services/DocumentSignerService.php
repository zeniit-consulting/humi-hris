<?php

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Storage;

class DocumentSignerService
{
    public function forCompany(?CompanySetting $setting): array
    {
        $path = function (?string $value): ?string {
            if (! $value || ! str_starts_with($value, 'company-document-assets/') || str_contains($value, '..') || ! Storage::disk('public')->exists($value)) {
                return null;
            }

            return Storage::disk('public')->path($value);
        };

        return [
            'name' => $setting?->document_signer_name,
            'position' => $setting?->document_signer_position ?: 'HR / Direktur',
            'signature' => $path($setting?->document_signature_path),
            'stamp' => $path($setting?->document_stamp_path),
        ];
    }
}
