<?php

namespace App\Http\Controllers;

use App\Models\CalendarAvailability;
use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(): Response
    {
        $availability = CalendarAvailability::query()
            ->get(['user_id', 'date', 'status'])
            ->mapWithKeys(fn (CalendarAvailability $entry) => [
                $entry->user_id . ':' . $entry->date->format('Y-m-d') => $entry->status,
            ]);

        $events = CalendarEvent::query()
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'date', 'title', 'color', 'repeat_annually'])
            ->groupBy(fn (CalendarEvent $event) => $event->date->format('Y-m-d'))
            ->map(fn ($dayEvents) => $dayEvents->map(fn (CalendarEvent $event) => [
                'id' => $event->id,
                'date' => $event->date->format('Y-m-d'),
                'title' => $event->title,
                'color' => $event->color,
                'repeatAnnually' => $event->color === 'green',
            ])->values());

        return Inertia::render('Calendar', [
            'players' => User::query()->orderBy('name')->get(['user_id', 'name'])->map(fn (User $user) => [
                'id' => (string) $user->user_id,
                'name' => $user->name,
            ]),
            'availability' => $availability,
            'events' => $events,
            'currentUserId' => (string) auth()->id(),
            'currentUserName' => auth()->user()->name,
        ]);
    }

    public function saveAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'in:yes,maybe,no'],
        ]);

        CalendarAvailability::query()->updateOrCreate(
            ['user_id' => $request->user()->user_id, 'date' => $validated['date']],
            ['status' => $validated['status']],
        );

        return response()->json(['date' => $validated['date'], 'status' => $validated['status']]);
    }

    public function clearAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        CalendarAvailability::query()
            ->where('user_id', $request->user()->user_id)
            ->whereDate('date', $validated['date'])
            ->delete();

        return response()->json(['date' => $validated['date']]);
    }

    public function saveEvent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'title' => ['required', 'string', 'max:160'],
            'color' => ['required', 'in:violet,blue,green,amber,rose'],
        ]);
        $title = trim($validated['title']);
        abort_if($title === '', 422, 'The event title cannot be blank.');

        $event = CalendarEvent::query()->create([
            'date' => $validated['date'],
            'title' => $title,
            'color' => $validated['color'],
            'repeat_annually' => $validated['color'] === 'green',
            'created_by' => $request->user()->user_id,
        ]);

        return response()->json([
            'id' => $event->id,
            'date' => $event->date->format('Y-m-d'),
            'title' => $event->title,
            'color' => $event->color,
            'repeatAnnually' => $event->color === 'green',
        ], 201);
    }

    public function updateEvent(Request $request, int $event): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'color' => ['required', 'in:violet,blue,green,amber,rose'],
        ]);
        $title = trim($validated['title']);
        abort_if($title === '', 422, 'The event title cannot be blank.');

        $calendarEvent = CalendarEvent::query()->findOrFail($event);
        $calendarEvent->update([
            'title' => $title,
            'color' => $validated['color'],
            'repeat_annually' => $validated['color'] === 'green',
        ]);

        return response()->json([
            'id' => $calendarEvent->id,
            'date' => $calendarEvent->date->format('Y-m-d'),
            'title' => $calendarEvent->title,
            'color' => $calendarEvent->color,
            'repeatAnnually' => $calendarEvent->color === 'green',
        ]);
    }

    public function deleteEvent(int $event): JsonResponse
    {
        $calendarEvent = CalendarEvent::query()->findOrFail($event);
        $calendarEvent->delete();

        return response()->json(['id' => $event]);
    }
}
