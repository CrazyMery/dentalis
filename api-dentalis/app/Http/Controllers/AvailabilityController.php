<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Availability;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
 
class AvailabilityController extends Controller
{
    public function create(Request $request){
        $validated = $request->validate([
            'doctor_id' => 'required|integer',
            'start_datetime' => 'required|date_format:Y-m-d H:i',
            'end_datetime' => 'required|date_format:Y-m-d H:i|after:start_datetime',
        ]);

        if($validated['start_datetime'] < now()) {
            return response()->json(['message' => 'Availability start date must be in the future'], 400);
        }

        if($validated['end_datetime'] < now()) {
            return response()->json(['message' => 'Availability end date must be in the future'], 400);
        }

        if($validated['start_datetime'] > $validated['end_datetime']) {
            return response()->json(['message' => 'Availability start date must be before end date'], 400);
        }

        $user = User::find(Auth::user()->id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $userTarget = User::find($validated['doctor_id']);
        if (! $userTarget) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        if($user->admin == 1 ){ // Admins can create availabilities for any doctor
            // Do nothing
        } else if($user->professional == 1) { // Professionals can only create availabilities for themselves
            if ($userTarget->id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } else {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    
        // Check for overlapping availabilities
        $overlappingAvailability = Availability::where('professionalId', $validated['doctor_id'])
            ->where(function ($query) use ($validated) {
                $query->whereBetween('startDatetime', [$validated['start_datetime'], $validated['end_datetime']])
                      ->orWhereBetween('endDatetime', [$validated['start_datetime'], $validated['end_datetime']])
                      ->orWhere(function ($query) use ($validated) {
                          $query->where('startDatetime', '<=', $validated['start_datetime'])
                                ->where('endDatetime', '>=', $validated['end_datetime']);
                      });
            })
        ->exists();

        if ($overlappingAvailability) {
            return response()->json(['message' => 'Availability overlaps with an existing availability'], 400);
        }

        $availability = Availability::create([
            'professionalId' => $validated['doctor_id'],
            'startDatetime' => $validated['start_datetime'],
            'endDatetime' => $validated['end_datetime'],
        ]);

        return response()->json([
            'message' => 'Availability created successfully',
            'availability' => $availability,
        ], 201);
    }


    public function get(Request $request)
    {   

        $availabilities = Availability::all();

        if($availabilities->isEmpty()) {
            return response()->json(['message' => 'No availabilities found'], 404);
        }

        return response()->json([
            'message' => 'Availabilities retrieved successfully',
            'availabilities' => $availabilities,
        ]);
    }

    public function delete(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer',
        ]);

        $availability = Availability::find($validated['id']);
        if (! $availability) {
            return response()->json(['message' => 'Availability not found'], 404);
        }

        $user = User::find(Auth::user()->id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }


        $userTarget = User::find($availability->professionalId);
        if (! $userTarget) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }


        if($user->admin == 1 ){ // Admins can delete any availability
            // Do nothing
        } else if($user->professional == 1) { // Professionals can only delete their own availabilities
            if ($userTarget->id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } else {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $availability->delete();

        return response()->json(['message' => 'Availability deleted successfully']);
    }
}
