<?php

namespace App\Filament\Concerns;

use App\Support\ArticleContent;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Feeds the phone preview beside the article editor (filament/phone-preview):
 * the form as it is right now, unsaved, in the shape the app renders. New
 * uploads are shown from their temporary links.
 */
trait HasPhonePreview
{
    #[Renderless]
    public function previewPayload(): array
    {
        $state = $this->withTemporaryUrls($this->data ?? []);
        $cover = $state['cover_image'] ?? null;
        $cover = is_array($cover) ? collect($cover)->first(fn ($v) => is_string($v)) : $cover;

        return [
            'title' => is_string($state['title'] ?? null) ? $state['title'] : '',
            'cover' => is_string($cover) ? ArticleContent::mediaUrl($cover) : null,
            'blocks' => ArticleContent::forApi($state['content'] ?? []),
        ];
    }

    private function withTemporaryUrls(mixed $value): mixed
    {
        if ($value instanceof TemporaryUploadedFile) {
            // Not every file type has a preview link (e.g. PDFs); those just don't show yet.
            return rescue(fn () => $value->temporaryUrl(), null, false);
        }

        return is_array($value) ? array_map(fn ($item) => $this->withTemporaryUrls($item), $value) : $value;
    }
}
