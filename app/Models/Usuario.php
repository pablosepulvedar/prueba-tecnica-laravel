<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Usuario extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'email', 'saldo'];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($usuario) {
            if ($usuario->saldo < 0) {
                throw new \Exception('Saldo no puede ser negativo');
            }
        });
    }
}
