<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\ClinicalToolForms;
use App\Support\ClinicalTools;

/** Study Tools: clinical calculators that run entirely in the browser. */
class ToolController extends Controller
{
    public function index()
    {
        return view('site.tools.index', [
            'groups' => ClinicalTools::grouped(),
            'start' => ClinicalTools::startHere(),
        ]);
    }

    public function show(string $slug)
    {
        $tool = ClinicalTools::find($slug);
        $form = ClinicalToolForms::for($slug);
        abort_unless($tool && $form, 404);

        $related = collect(ClinicalTools::grouped()[$tool['group']])->except($slug)->take(6)->all();

        return view('site.tools.show', compact('slug', 'tool', 'form', 'related'));
    }
}
