<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cópia do título e do texto de uma página em cada gravação. */
class Versao extends Model
{
    protected $table = 'versoes';

    protected $guarded = ['id'];
}
