<?php

namespace App\Filament\Concerns;

use App\Filament\ContentBlocks;

/**
 * The translatable pages keep the non-active language's data outside the
 * form (it never passes through the Builder), so convert it here too.
 */
trait PreparesContentBlocks
{
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (array_key_exists('content', $data)) {
            $data['content'] = ContentBlocks::toBuilderState($data['content']);
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (array_key_exists('content', $data)) {
            $data['content'] = ContentBlocks::normalize($data['content']);
        }

        return $data;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->mutateFormDataBeforeSave($data);
    }
}
