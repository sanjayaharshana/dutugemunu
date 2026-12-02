<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A registration submitted through the public Maths Olympiad seminar sign-up form. */
class OlympiadRegistration extends Model
{
    protected $fillable = ['student_name', 'guardian_name', 'whatsapp_number', 'address'];
}
