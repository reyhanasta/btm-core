<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * Log aktivitas pengguna (tabel activity_log, DB btm_core).
 *
 * @property int $id
 * @property string|null $log_name
 * @property string $description
 * @property string|null $event
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property string|null $causer_type
 * @property string|null $causer_id
 * @property Collection<string, mixed>|null $properties
 * @property string|null $batch_uuid
 * @property string|null $request_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $url
 * @property string|null $method
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model|null $causer
 * @property-read Model|null $subject
 */
class Activity extends SpatieActivity {}
