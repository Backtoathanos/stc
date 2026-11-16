<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $table = 'stc_unit';
    public $timestamps = false;
    protected $primaryKey = 'stc_unit_id';
    protected $fillable = ['stc_unit_title', 'stc_unit_status'];
}
