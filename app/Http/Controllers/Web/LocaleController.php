<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /** Switch the app language; remembered on the account and for guests. */
    public function update(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(config('cms.locales'))],
        ]);

        $request->session()->put('locale', $data['locale']);
        $request->user()?->update(['locale' => $data['locale']]);

        return back();
    }
}
