<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PolicyVersion;
use App\Support\PolicyFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PolicyVersionController extends Controller
{
    public function index(): View
    {
        $policies = PolicyVersion::orderByDesc('created_at')->get();

        return view('admin.policies.index', compact('policies'));
    }

    public function create(): View
    {
        $latest = PolicyVersion::where('policy_key', 'guest_policy')
            ->orderByDesc('id')
            ->value('version');

        $suggestedVersion = '1.0';
        if ($latest && preg_match('/^(\d+)\.(\d+)$/', $latest, $m)) {
            $suggestedVersion = $m[1] . '.' . ((int) $m[2] + 1);
        } elseif ($latest) {
            $suggestedVersion = $latest . '.1';
        }

        return view('admin.policies.create', compact('suggestedVersion'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'policy_key' => ['required', 'string', 'max:100'],
            'version' => [
                'required',
                'string',
                'max:50',
                Rule::unique('policy_versions', 'version')->where('policy_key', $request->input('policy_key')),
            ],
            'title' => ['required', 'string', 'max:191'],
            'content' => ['required', 'string'],
        ], [
            'version.unique' => 'Nomor versi ini sudah digunakan untuk Policy Key tersebut. Gunakan nomor versi baru.',
        ]);

        $policy = PolicyVersion::create([
            ...$request->only('policy_key', 'version', 'title', 'content'),
            'created_by_admin_id' => Auth::guard('admin')->id(),
        ]);

        return redirect()->route('admin.policies.show', $policy)->with('success', 'Kebijakan berhasil dibuat.');
    }

    public function show(PolicyVersion $policy): View
    {
        $sections = PolicyFormatter::parse($policy->content);

        return view('admin.policies.show', compact('policy', 'sections'));
    }

    public function edit(PolicyVersion $policy): View
    {
        return view('admin.policies.edit', compact('policy'));
    }

    public function update(Request $request, PolicyVersion $policy): RedirectResponse
    {
        $request->validate([
            'policy_key' => ['required', 'string', 'max:100'],
            'version' => [
                'required',
                'string',
                'max:50',
                Rule::unique('policy_versions', 'version')
                    ->where('policy_key', $request->input('policy_key'))
                    ->ignore($policy->id),
            ],
            'title' => ['required', 'string', 'max:191'],
            'content' => ['required', 'string'],
        ], [
            'version.unique' => 'Nomor versi ini sudah digunakan untuk Policy Key tersebut. Gunakan nomor versi baru.',
        ]);

        $policy->update($request->only('policy_key', 'version', 'title', 'content'));

        return redirect()->route('admin.policies.show', $policy)->with('success', 'Kebijakan berhasil diperbarui.');
    }

    public function publish(PolicyVersion $policy): RedirectResponse
    {
        DB::transaction(function () use ($policy) {
            PolicyVersion::where('policy_key', $policy->policy_key)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $policy->update([
                'is_current' => true,
                'published_at' => now(),
            ]);
        });

        return redirect()->route('admin.policies.index')->with('success', 'Kebijakan berhasil dipublikasikan.');
    }
}
