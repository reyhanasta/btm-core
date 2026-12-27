<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class ActivityLogService
{
    /**
     * @param  array{q: string, log_name: string, event: string, from: string, to: string}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Activity::query()
            ->with('causer:id,name,email')
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $search = $filters['q'];

                $query->where(function ($where) use ($search): void {
                    $where->where('description', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%")
                        ->orWhere('subject_id', 'like', "%{$search}%")
                        ->orWhereIn('causer_id', User::query()
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->select('id'));
                });
            })
            ->when($filters['log_name'] !== '', fn ($query) => $query->where('log_name', $filters['log_name']))
            ->when($filters['event'] !== '', fn ($query) => $query->where('event', $filters['event']))
            ->when($filters['from'] !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Activity $activity): array => $this->present($activity));
    }

    /**
     * @return list<string>
     */
    public function logNames(): array
    {
        $names = Activity::query()
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name')
            ->map(fn ($name): string => (string) $name)
            ->all();

        return array_values($names);
    }

    /**
     * @return list<string>
     */
    public function events(): array
    {
        $events = Activity::query()
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->map(fn ($event): string => (string) $event)
            ->all();

        return array_values($events);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Activity $activity): array
    {
        $properties = $activity->properties?->toArray() ?? [];

        $causer = $activity->causer;

        return [
            'id' => $activity->id,
            'log_name' => $activity->log_name,
            'event' => $activity->event,
            'description' => $activity->description,
            'subject_type' => $activity->subject_type ? class_basename((string) $activity->subject_type) : null,
            'subject_id' => $activity->subject_id,
            'causer' => $causer instanceof User ? [
                'id' => $causer->id,
                'name' => $causer->name,
                'email' => $causer->email,
            ] : null,
            'old' => Arr::get($properties, 'old'),
            'new' => Arr::get($properties, 'attributes'),
            'properties' => Arr::except($properties, ['old', 'attributes']),
            'request_id' => $activity->request_id,
            'ip_address' => $activity->ip_address,
            'user_agent' => $activity->user_agent,
            'url' => $activity->url,
            'method' => $activity->method,
            'created_at' => $activity->created_at?->toISOString(),
        ];
    }
}
