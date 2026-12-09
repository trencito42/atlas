<?php

namespace App\Http\Controllers;

use App\Services\BbcodeService;
use Illuminate\Http\Request;

class BbcodeController extends Controller
{
    public function __construct(private BbcodeService $bbcode) {}

    // POST /bbcode/preview
    public function preview(Request $request)
    {
        $data = $request->validate([
            'content' => 'nullable|string|max:20000',
        ]);

        $html = '';
        if (! empty($data['content'])) {
            $html = $this->bbcode->parse($data['content']);
        }

        return response()->json(['html' => $html]);
    }
}
