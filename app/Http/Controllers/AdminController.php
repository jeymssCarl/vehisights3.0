<?php

namespace App\Http\Controllers;

use App\Models\AdminAccessRequest;
use App\Models\User;
use App\Notifications\SystemActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin', [
            'users' => User::query()->with('adminAccessRequest')->orderBy('name')->get(),
            'accessRequests' => AdminAccessRequest::query()
                ->with(['user', 'reviewer'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest('updated_at')
                ->get(),
        ]);
    }

    public function approve(AdminAccessRequest $accessRequest): RedirectResponse
    {
        DB::transaction(function () use ($accessRequest) {
            $accessRequest->refresh();
            $accessRequest->user()->update(['role' => 'admin', 'is_active' => true]);
            $accessRequest->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        });

        $accessRequest->user->notify(new SystemActivityNotification([
            'title' => 'Administrator access approved',
            'message' => 'Your administrator access request was approved. You can now manage VehiSights records.',
            'url' => route('dashboard'),
            'category' => 'admin_access',
            'action' => 'approved',
            'entity_id' => $accessRequest->getKey(),
            'actor_id' => auth()->id(),
            'actor_name' => auth()->user()->name ?: auth()->user()->email,
        ]));

        return back()->with('status', 'Administrator access approved.');
    }

    public function reject(AdminAccessRequest $accessRequest): RedirectResponse
    {
        $accessRequest->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $accessRequest->user->notify(new SystemActivityNotification([
            'title' => 'Administrator access request reviewed',
            'message' => 'Your administrator access request was not approved. Your viewer access remains active.',
            'url' => route('dashboard'),
            'category' => 'admin_access',
            'action' => 'rejected',
            'entity_id' => $accessRequest->getKey(),
            'actor_id' => auth()->id(),
            'actor_name' => auth()->user()->name ?: auth()->user()->email,
        ]));

        return back()->with('status', 'Administrator access request rejected.');
    }
}
