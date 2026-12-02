<?php

namespace App\Http\Controllers;

use App\Models\OlympiadRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OlympiadRegistrationController extends Controller
{
    public function create(): View
    {
        return view('pages.olympiad-registration');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_name'    => ['required', 'string', 'max:160'],
            'guardian_name'   => ['required', 'string', 'max:160'],
            'whatsapp_number' => ['required', 'string', 'max:20'],
            'address'         => ['required', 'string', 'max:500'],
        ]);

        OlympiadRegistration::create($data);

        return back()->with('status', 'දුටුගැමුනුවේ අභිමානය ඉදිරියටම අරගෙන යන්න තාර්කික දක්ශ දරුවන් බිහිකිරිමට සහය දීම ආදි ශිෂ්‍ය සංගමයේ වන අපගේ අරමුණයි… ස්තුතියි අපි ඔබව සම්බන්ධ කරගන්නෙමු');
    }
}
