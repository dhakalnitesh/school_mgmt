<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectType extends Model
{
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'subject_types_id');
    }
}
