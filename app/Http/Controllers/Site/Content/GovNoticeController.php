<?php

namespace App\Http\Controllers\Site\Content;

use App\Http\Controllers\Controller;
use App\Models\GovNotice;
use Illuminate\Http\Request;

class GovNoticeController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['source' => 'nullable|string|max:20']);
        $source = isset(GovNotice::SOURCES[$data['source'] ?? '']) ? $data['source'] : null;

        $notices = GovNotice::active()
            ->when($source, fn ($q) => $q->where('source', $source))
            ->latestFirst()
            ->paginate(25, ['id', 'source', 'title', 'url', 'published_on'])
            ->withQueryString();

        return view('site.content.gov-notices.index', compact('notices', 'source'));
    }
}
