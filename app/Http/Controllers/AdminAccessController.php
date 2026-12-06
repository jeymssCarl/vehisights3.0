<?php

namespace App\Http\Controllers;

use App\Models\AdminAccessRequest;
use App\Models\User;
use App\Notifications\SystemActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AdminAccessController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'role' => $user->role,
            'can_manage' => $user->isAdmin(),
            'request_status' => $user->adminAccessRequest?->status,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return response()->json([
                'message' => 'Your account already has administrator access.',
                'request_status' => 'approved',
            ]);
        }

        [$accessRequest, $shouldNotify] = DB::transaction(function () use ($user) {
            $accessRequest = AdminAccessRequest::query()->lockForUpdate()->firstOrNew([
                'user_id' => $user->getKey(),
            ]);

            if ($accessRequest->exists && $accessRequest->status === 'pending') {
                return [$accessRequest, false];
            }

            $accessRequest->forceFill([
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();

            return [$accessRequest, true];
        });

        if ($shouldNotify) {
            $admins = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $user->getKey())
                ->get();

            Notification::send($admins, new SystemActivityNotification([
                'title' => 'Administrator access requested',
                'message' => ($user->name ?: $user->email).' requested administrator access.',
                'url' => route('admin', ['tab' => 'requests']),
                'category' => 'admin_access',
                'action' => 'requested',
                'entity_id' => $accessRequest->getKey(),
                'actor_id' => $user->getKey(),
                'actor_name' => $user->name ?: $user->email,
            ]));
        }

        return response()->json([
            'message' => 'Your administrator access request was sent for review.',
            'request_status' => 'pending',
        ]);
    }
}
