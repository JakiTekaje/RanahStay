<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentRun extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'command',
        'status',
        'summary',
        'model',
        'steps',
        'proposals',
        'execution_results',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'proposals' => 'array',
            'execution_results' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'command' => $this->command,
            'status' => $this->status,
            'summary' => $this->summary,
            'model' => $this->model,
            'steps' => $this->steps ?? [],
            'proposals' => $this->proposals ?? [],
            'execution_results' => $this->execution_results ?? [],
            'approved_at' => $this->approved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
