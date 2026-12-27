<?php

namespace App\Services;

use App\Models\Activity;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use UnitEnum;

class AuditLogger
{
    /** @var list<string> */
    private const SENSITIVE_KEY_PATTERNS = [
        'password',
        'token',
        'secret',
        'recovery_code',
        'api_key',
    ];

    /**
     * Catat satu aktivitas audit. Bila causer tidak diberikan, Spatie memakai user login saat ini.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $event,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        string $logName = 'audit',
        Model|int|string|null $causer = null,
    ): ?Activity {
        $logger = activity($logName)
            ->event($event)
            ->withProperties($this->sanitize($properties));

        if ($subject instanceof Model) {
            $logger->performedOn($subject);
        }

        if ($causer !== null) {
            $logger->causedBy($causer);
        }

        /** @var Activity|null $activity */
        $activity = $logger->log($description);

        return $activity;
    }

    /**
     * Lengkapi log dengan konteks request (request_id, IP, user agent, URL, method).
     */
    public function enrich(Activity $activity): void
    {
        $request = request();

        $requestId = $request->attributes->get('request_id');

        if (! is_string($requestId) || $requestId === '') {
            $requestId = (string) Str::uuid();
            $request->attributes->set('request_id', $requestId);
        }

        $activity->request_id ??= $requestId;
        $activity->ip_address ??= $request->ip();
        $activity->user_agent ??= $this->limit($request->userAgent(), 1000);
        $activity->url ??= $this->limit($request->fullUrl(), 2048);
        $activity->method ??= $request->method();
    }

    /**
     * Sensor nilai sensitif dan normalisasi nilai non-skalar agar aman disimpan sebagai JSON.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public function sanitize(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            $sanitized[$key] = match (true) {
                is_array($value) => $this->sanitize($value),
                $value instanceof UploadedFile => [
                    'file' => $value->getClientOriginalName(),
                    'size' => $value->getSize(),
                ],
                $value instanceof BackedEnum => $value->value,
                $value instanceof UnitEnum => $value->name,
                $value instanceof DateTimeInterface => $value->format(DATE_ATOM),
                default => $value,
            };
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = Str::lower($key);

        foreach (self::SENSITIVE_KEY_PATTERNS as $needle) {
            if (str_contains($normalized, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function limit(?string $value, int $maxLength): ?string
    {
        return $value === null ? null : mb_substr($value, 0, $maxLength);
    }
}
