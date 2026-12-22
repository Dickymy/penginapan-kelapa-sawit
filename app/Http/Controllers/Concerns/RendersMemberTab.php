<?php

namespace App\Http\Controllers\Concerns;

use App\Support\MemberNavBadges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

trait RendersMemberTab
{
    protected function isSubtabRequest(Request $request): bool
    {
        return $request->header('X-Member-Fragment') === '1'
            && $request->header('X-Member-Subtab') === '1';
    }

    /**
     * Render either the full SSR page or the lightweight JSON fragment
     * when requested with X-Member-Fragment: 1.
     *
     * @param  array<string, mixed>  $data
     */
    protected function renderMemberTab(
        Request $request,
        string $tab,
        string $title,
        string $fullView,
        string $partialView,
        array $data = [],
    ): View|JsonResponse {
        if ($request->header('X-Member-Fragment') === '1') {
            return response()->json([
                'tab' => $tab,
                'title' => $title,
                'html' => view($partialView, $data)->render(),
                'badges' => MemberNavBadges::for($request->user()),
                'server_time' => now()->toIso8601String(),
            ]);
        }

        return view($fullView, $data);
    }

    /**
     * Render only the inner list partial of a member tab (e.g. Bookings Active/Completed/Cancelled
     * or Points All/In/Out) so static headers, balance cards, and segmented pills stay untouched.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, int>  $counts
     */
    protected function renderMemberSubtab(
        Request $request,
        string $tab,
        string $subtab,
        string $title,
        string $partialView,
        array $data = [],
        array $counts = [],
    ): JsonResponse {
        return response()->json([
            'tab' => $tab,
            'subtab' => $subtab,
            'title' => $title,
            'html' => view($partialView, $data)->render(),
            'counts' => $counts,
            'badges' => MemberNavBadges::for($request->user()),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
