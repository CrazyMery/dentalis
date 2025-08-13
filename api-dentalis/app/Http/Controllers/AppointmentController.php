<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Apt_Doctor;
use App\Models\Availability;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AppointmentController extends Controller
{
    /**
     * Create a new appointment for the current user.
     */
    public function create(Request $request)
    {   
        $user = User::find(Auth::user()->id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }


        if ($user->admin == 1) { // Cas admin
            $validated = $request->validate([
                'id' => 'required|integer',
                'date' => 'required|date_format:Y-m-d H:i',
                'duration' => 'required|integer', // Pas de max de durée
                'doctor_id' => 'required|integer',
                'description' => 'string|nullable',
            ]);

            $target = User::find($validated['id']);
            if (! $target) {
                return response()->json(['message' => 'User not found'], 404);
            } 
            $professionalTarget = User::find($validated['doctor_id']);
            if (! $professionalTarget) {
                return response()->json(['message' => 'Doctor not found'], 404);
            }

            $userId = $validated['id'];
            $date = $validated['date'];
            $duration = $validated['duration'];
            $doctorId = $validated['doctor_id'];
            $description = $validated['description'];

        } else if ($user->professional == 1) { // Cas professionnel
            $validated = $request->validate([
                'id' => 'required|integer',
                'date' => 'required|date_format:Y-m-d H:i',
                'duration' => 'required|integer', // Pas de max de durée
                'description' => 'string|nullable',
            ]);

            $target = User::find($validated['id']);
            if (! $target) {
                return response()->json(['message' => 'User not found'], 404);
            } 

            $userId = $validated['id'];
            $date = $validated['date'];
            $duration = $validated['duration'];
            $doctorId = $user->id;
            $description = $validated['description'];

        } else { // Cas patient
            $validated = $request->validate([
                'date' => 'required|date_format:Y-m-d H:i',
                'duration' => 'required|integer|max:120',
                'doctor_id' => 'required|integer',
                'description' => 'string|nullable',
            ]);
            
            $professionalTarget = User::find($validated['doctor_id']);
            if (! $professionalTarget) {
                return response()->json(['message' => 'Doctor not found'], 404);
            }

            $userId = $user->id;
            $date = $validated['date'];
            $duration = $validated['duration'];
            $doctorId = $validated['doctor_id'];
            $description = $validated['description'];
        }

        // Convert date to timestamps
        $requestedStart = strtotime($date);
        $requestedEnd = $requestedStart + ($duration * 60);

        // Check for existing appointments
        $existingAppointmentsIds = Apt_Doctor::where('idProfessional', $doctorId)
            ->pluck('idApt');

        $existingAppointments = Appointment::whereIn('id', $existingAppointmentsIds)
            ->where(function ($query) use ($requestedStart, $requestedEnd) {
                $query->whereBetween('date', [date('Y-m-d H:i:s', $requestedStart), date('Y-m-d H:i:s', $requestedEnd)])
                        ->orWhereRaw('? BETWEEN date AND DATE_ADD(date, INTERVAL duration MINUTE)', [date('Y-m-d H:i:s', $requestedStart)])
                        ->orWhereRaw('? BETWEEN date AND DATE_ADD(date, INTERVAL duration MINUTE)', [date('Y-m-d H:i:s', $requestedEnd)]);
            })
            ->get();

        if ($existingAppointments->isNotEmpty()) {
            return response()->json(['error' => 'The doctor is not available at the requested time.'], 409);
        }

        // Check for doctor's availability
        $availability = Availability::where('professionalId', $doctorId)
            ->where('startDatetime', '<=', date('Y-m-d H:i:s', $requestedStart))
            ->where('endDatetime', '>=', date('Y-m-d H:i:s', $requestedEnd))
            ->first();

        if (!$availability) {
            return response()->json(['error' => 'The doctor is not available at the requested time.'], 409);
        }

        $rdv = new Appointment();
        $rdv->clientId = $userId;
        $rdv->date = $date;
        $rdv->duration = $duration;
        $rdv->description = $description;

        $rdv->save();

        $apt_doctor = new Apt_Doctor();
        $apt_doctor->idProfessional = $doctorId;
        $apt_doctor->idApt = $rdv->id;
        $apt_doctor->save();

        return response()->json($rdv, 201);
    }

    /**
     * Get the appointments of the current user.
     */
    public function get(Request $request)
    {
        $user = User::find(Auth::user()->id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($user->admin == 1 || $user->professional == 1) {
            $appointments = Appointment::all();
            $appointments = $appointments->map(function ($appointment) {
                $doctor = Apt_Doctor::where('idApt', $appointment->id)
                    ->first()
                    ->idProfessional;

                return [
                    'appointment' => $appointment,
                    'doctor_id' => $doctor,
                ];
            });
        } else {
            $appointments = Appointment::all();
            $appointments = $appointments->map(function ($appointment) {
                $doctor = Apt_Doctor::where('idApt', $appointment->id)
                    ->first()
                    ->idProfessional;

                return [
                    'date' => $appointment->date,
                    'duration' => $appointment->duration,
                    'doctor_id' => $doctor,
                ];
            });
        }

        return response()->json($appointments);
    }

    /**
     * Delete an appointment of the current user.
     */
    public function delete(Request $request){
        $user = User::find(Auth::user()->id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $validated = $request->validate([
            'id' => 'required|integer',
        ]);

        $appointment = Appointment::find($validated['id']);
        if (! $appointment) {
            return response()->json(['message' => 'Appointment not found'], 404);
        }

        $userTarget = User::find($appointment->clientId);
        if (! $userTarget) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($user->admin == 1) { // Admins can delete any appointment
            // Do nothing
        } else if ($user->professional == 1) { // Professionals can only delete their own appointments
            if ($userTarget->id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } else { // Patients can only delete their own appointments only if the appointement is in less than 24h
            $date = strtotime($appointment->date);
            $now = time();
            if ($date - $now < 86400) {
                return response()->json(['message' => 'Unauthorized too late'], 403);
            }
            if ($userTarget->id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $appointment->delete();

        return response()->json(['message' => 'Appointment deleted successfully']);
    }
}