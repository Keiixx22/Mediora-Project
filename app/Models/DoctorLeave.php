<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorLeave extends Model
{
    public $timestamps = false;

    protected $fillable = ['date'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
