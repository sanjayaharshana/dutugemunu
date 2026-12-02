<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OlympiadRegistration;

class OlympiadRegistrationController extends Controller
{
    public function index()
    {
        return view('admin.olympiad.index', [
            'registrations' => OlympiadRegistration::orderByDesc('created_at')->get(),
        ]);
    }

    public function destroy(OlympiadRegistration $olympiadRegistration)
    {
        $olympiadRegistration->delete();

        return redirect()->route('admin.olympiad.index')->with('status', 'Registration deleted.');
    }
}
