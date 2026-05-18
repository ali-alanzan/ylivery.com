<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\StaticPage\UpdateRequest;
use App\Models\StaticPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaticPageController extends Controller
{
    public function index(): View
    {
        $pages = StaticPage::query()
            ->whereIn('slug', StaticPage::SLUGS)
            ->orderBy('slug')
            ->get();

        return view('dashboard.static-pages.index', compact('pages'));
    }

    public function edit(StaticPage $staticPage): View
    {
        return view('dashboard.static-pages.edit', [
            'page' => $staticPage,
        ]);
    }

    public function update(UpdateRequest $request, StaticPage $staticPage): RedirectResponse
    {
        $staticPage->update($request->validated());

        return redirect()
            ->route('admin.static-pages.index')
            ->with('success', __('Page updated successfully.'));
    }
}
