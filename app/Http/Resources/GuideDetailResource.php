<?php

namespace App\Http\Resources;

use App\Support\ArticleContent;
use Illuminate\Http\Request;

class GuideDetailResource extends GuideSummaryResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'content' => ArticleContent::forApi($this->getTranslation('content', app()->getLocale())),
        ];
    }
}
