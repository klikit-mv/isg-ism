<?php

namespace App\Http\Controllers;

use App\Exceptions\ScoutException;
use App\Services\LeadershipPostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadershipPostController extends Controller
{
    public function __construct(private LeadershipPostService $posts) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('leadership.posts', ['posts' => $this->posts->all()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'senior' => ['nullable', 'boolean']]);

        try {
            $this->posts->add($data['name'], $request->boolean('senior'), $request->user());
        } catch (ScoutException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'The post was added.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);

        try {
            $this->posts->remove($data['name'], $request->user());
        } catch (ScoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'The post was removed. Existing records keep their post.');
    }
}
