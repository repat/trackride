<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:de,en'],
        ]);

        $request->session()->put('locale', $validated['locale']);

        $user = $request->user();
        if ($user !== null) {
            $user->forceFill(['locale' => $validated['locale']])->saveQuietly();
        }

        return redirect()->back();
    }
}
