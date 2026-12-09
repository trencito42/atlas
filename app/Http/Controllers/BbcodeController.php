<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BbcodeService;

class BbcodeController extends Controller
{
    public function __construct(private BbcodeService $bbcode)
    {
    }

    // POST /bbcode/preview
    public function preview(Request $request)
    {
        $data = $request->validate([
            'content' => 'nullable|string|max:20000',
        ]);

        $html = '';
        if (!empty($data['content'])) {
            $html = $this->bbcode->parse($data['content']);
        }

        return response()->json(['html' => $html]);
    }
}

