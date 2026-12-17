<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One record this app reported to the hub (step family): what was sent last (fingerprint, revision, deleted) and what
 * became of it (status). Written only by App\Hub\HubReporter and App\Hub\HubDeliveryTracker.
 */
class HubReport extends Model
{
    public const SENT = 'sent';

    public const PENDING = 'pending';

    public const FAILED = 'failed';

    /** Why a report failed or waits: the hub refused it, could not be reached, or the queue gave up. */
    public const REFUSED = 'refused';

    public const UNREACHABLE = 'unreachable';

    public const GAVE_UP = 'gave_up';

    /** A report still pending after this long means no queue worker runs (docs/family.md 8). */
    public const STALE_MINUTES = 15;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['deleted' => 'boolean', 'revision' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "deadline/12" → "12" */
    public function recordId(): string
    {
        return (string) substr($this->subject, strlen($this->resource) + 1);
    }
}
