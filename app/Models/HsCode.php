<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HsCode extends Model
{
    protected $fillable = ['code', 'description', 'customs_duty', 'supplementary_duty', 'regulatory_duty', 'vat', 'advance_income_tax', 'advance_tax'];

}
