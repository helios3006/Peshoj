<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\StoreRegistration;
use App\Models\User;
use App\Notifications\StoreRegistrationSubmitted;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification;

class StoreRegistrationController extends Controller
{
    /**
     * Submit a store's application to join Peshoj as a listed seller.
     * Public endpoint — reviewed by staff in the Filament admin.
     */
    public function store(StoreRegistrationRequest $request): JsonResponse
    {
        $registration = StoreRegistration::create($request->validated());

        Notification::send(
            User::role('admin')->get(),
            new StoreRegistrationSubmitted($registration)
        );

        return response()->json([
            'message' => 'Aplikimi u dërgua me sukses.',
            'id' => $registration->id,
        ], 201);
    }
}
