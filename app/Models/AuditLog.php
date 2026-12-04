<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'action'];

    public static function record(string $action): void
    {
        self::create(['user_id' => auth()->id(), 'action' => $action]);
    }
}
