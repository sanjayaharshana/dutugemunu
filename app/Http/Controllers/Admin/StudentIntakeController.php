<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentIntakeResult;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentIntakeController extends Controller
{
    /** The list of year sheets, or the results on one of them (?year=2026). */
    public function index(Request $request): View
    {
        if ($year = $request->integer('year')) {
            return view('admin.student-intake.sheet', [
                'year' => $year,
                'results' => StudentIntakeResult::forYear($year)->get(),
            ]);
        }

        return view('admin.student-intake.index', ['sheets' => StudentIntakeResult::sheets()]);
    }

    public function create(Request $request)
    {
        $years = StudentIntakeResult::years();

        return view('admin.student-intake.form', [
            'result' => new StudentIntakeResult(['year' => $request->query('year', $years[0] ?? now()->year)]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        StudentIntakeResult::create($data);

        return redirect()->route('admin.student-intake.index', ['year' => $data['year']])
            ->with('status', 'Result added.');
    }

    public function edit(StudentIntakeResult $result)
    {
        return view('admin.student-intake.form', ['result' => $result]);
    }

    public function update(Request $request, StudentIntakeResult $result)
    {
        $data = $this->validated($request);

        $result->update($data);

        return redirect()->route('admin.student-intake.index', ['year' => $data['year']])
            ->with('status', 'Result updated.');
    }

    public function destroy(StudentIntakeResult $result)
    {
        $year = $result->year;

        $result->delete();

        return redirect()->route('admin.student-intake.index', ['year' => $year])
            ->with('status', 'Result deleted.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'cert_no' => ['nullable', 'string', 'max:40'],
            'child_name' => ['required', 'string', 'max:160'],
            'parent_name' => ['nullable', 'string', 'max:160'],
            'religion' => ['nullable', 'string', 'max:60'],
            'gender' => ['nullable', 'string', 'max:30'],
            'marks' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
    }
}
