<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyEvaluationScore extends Model
{
    protected $fillable = [
        'monthly_evaluation_id',
        'aspect_id',
        'aspect_name_snapshot',
        'aspect_scope_snapshot',
        'sort_order',
        'grade',
        'numeric_score',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'numeric_score' => 'integer',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(MonthlyEvaluation::class, 'monthly_evaluation_id');
    }

    public function aspect(): BelongsTo
    {
        return $this->belongsTo(EvaluationAspect::class, 'aspect_id');
    }
}
