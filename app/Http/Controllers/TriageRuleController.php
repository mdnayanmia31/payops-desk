<?php

namespace App\Http\Controllers;

use App\Http\Requests\ToggleRuleRequest;
use App\Http\Requests\TriageRuleRequest;
use App\Models\TriageRule;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TriageRuleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('rules/index', [
            'rules' => TriageRule::orderBy('id')->get([
                'id', 'name', 'match_field', 'match_pattern', 'assign_priority',
                'assign_category', 'auto_escalate', 'is_active',
            ]),
        ]);
    }

    public function store(TriageRuleRequest $request): RedirectResponse
    {
        TriageRule::create($request->validated());

        return to_route('rules.index')->with('notice', ['message' => 'Triage rule created.']);
    }

    public function update(TriageRuleRequest $request, TriageRule $rule): RedirectResponse
    {
        $rule->update($request->validated());

        return to_route('rules.index')->with('notice', ['message' => 'Triage rule updated.']);
    }

    public function toggle(ToggleRuleRequest $request, TriageRule $rule): RedirectResponse
    {
        $rule->update($request->validated());

        return back()->with('notice', ['message' => $rule->is_active ? 'Rule enabled.' : 'Rule disabled.']);
    }

    public function destroy(TriageRule $rule): RedirectResponse
    {
        $rule->delete();

        return to_route('rules.index')->with('notice', ['message' => 'Triage rule deleted.']);
    }
}
