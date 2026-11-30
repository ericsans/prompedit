<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserCreditsController extends Controller
{
    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request Form request instance.
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => [
                'required',
                'integer',
                'in:500,1000,2500,5000'
            ],
        ]);

        $request->user()->increment('balance', $validated['amount']);

        return back();
    }
}
