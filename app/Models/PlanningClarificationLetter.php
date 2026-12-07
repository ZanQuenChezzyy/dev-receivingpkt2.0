<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class PlanningClarificationLetter extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'planning_clarification_id',
        'stage_code',
        'letter_number',
        'pr_number',
        'sender',
        'recipient',
        'subject',
        'letter_date',
        'due_date',
        'replied_at',
        'attachment_path',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'due_date' => 'date',
            'replied_at' => 'date',
        ];
    }

    public function overdueDays(?Carbon $referenceDate = null): int
    {
        if ($this->replied_at !== null || ! $this->due_date instanceof Carbon) {
            return 0;
        }

        $today = ($referenceDate ? $referenceDate->copy() : Carbon::now())->startOfDay();
        $due = $this->due_date->copy()->startOfDay();

        if ($today->lessThanOrEqualTo($due)) {
            return 0;
        }

        return (int) $due->diffInDays($today);
    }

    /**
     * @return BelongsTo<PlanningClarification, $this>
     */
    public function clarification(): BelongsTo
    {
        return $this->belongsTo(PlanningClarification::class, 'planning_clarification_id');
    }
}
