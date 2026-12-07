<?php

namespace App\Http\Middleware;

use App\Models\Student;
use Closure;
use Illuminate\Http\Request;

class EnsureFinalProjectUnlocked
{
    public function handle(Request $request, Closure $next)
    {
        $studentId = $request->session()->has('student_id')
            ? decrypt($request->session()->get('student_id'))
            : null;

        $student = $studentId ? Student::find($studentId) : null;

        if (!$student || !$student->is_final_project_unlocked) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Akses menu Tugas Akhir Anda belum dibuka oleh Admin/Kaprodi.');
        }

        return $next($request);
    }
}
