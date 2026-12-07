<?php

namespace App\Http\Controllers\AdminController;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CardCounseling;
use App\Models\Counseling;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CounselingController extends Controller
{
    /**
     * Menampilkan daftar angkatan mahasiswa bimbingan dosen.
     */
    public function index()
    {
        $angkatan = Student::where('id_lecturer', Auth::id())
            ->select('angkatan', DB::raw('count(*) as total'))
            ->groupBy('angkatan')
            ->orderBy('angkatan', 'asc')
            ->get();

        return view('admin.counseling.index', compact('angkatan'));
    }

    /**
     * Menampilkan mahasiswa per angkatan.
     */
    public function getStudentsByBatch($batch, Request $request)
    {
        $search = $request->input('search');

        $students = Student::withCount('counselings')
            ->where('id_lecturer', Auth::id())
            ->where('angkatan', $batch)
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('angkatan', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->appends(['search' => $search]);

        return view('admin.students.index', compact('students', 'batch'));
    }

    public function getStudentsByBatchByCourse(Request $request, $batch)
    {
        $students = Student::with(['counselings'])
        ->where('id_lecturer', Auth::id())
        ->where('angkatan', $batch)
        ->get();

        $students->map(function ($student) {
            $student->counselings->map(function ($counseling) {
                $counseling->failed_courses_detail  = $counseling->failed_courses_objects;
                $counseling->retaken_courses_detail = $counseling->retaken_courses_objects;
            });
            return $student;
        });
       
        return view('admin.counseling.course-failorretake', compact('students'));
    }
    /**
     * Form tambah counseling mahasiswa.
     */
    public function counselingAdd()
    {
        $students = Student::where('is_counseling', 0)->get();

        return view('students.counseling.add_form_student', compact('students'));
    }

    /**
     * Toggle status counseling mahasiswa.
     */
    public function openClose($id)
    {
        $student = Student::findOrFail($id);
        $student->is_counseling = $student->is_counseling ? 0 : 1;
        $student->save();

        return redirect()->back()->with('success', 'Status counseling berhasil diubah.');
    }

    /**
     * Toggle status edit data mahasiswa.
     */
    public function openCloseEdit($id)
    {
        $student = Student::findOrFail($id);
        $student->is_edited = $student->is_edited ? 0 : 1;
        $student->save();

        return redirect()->back()->with('success', 'Status Edit Data berhasil diubah.');
    }

    /**
     * Monitoring log bimbingan PA mahasiswa satu prodi untuk Kaprodi/Superuser.
     */
    public function prodiLogs(Request $request)
    {
        $role = User::normalizeRole(Auth::user()?->role);
        abort_unless(in_array($role, ['superadmin', 'masteradmin'], true), 403);

        $userProdi = trim((string) Auth::user()?->program_studi);
        $lockedProdi = ($role === 'superadmin' && $userProdi !== '') ? $userProdi : null;
        $prodiFilter = $lockedProdi ?? trim((string) $request->input('prodi'));
        $dosenId = $request->input('dosen_id');
        $angkatan = $request->input('angkatan');
        $search = trim((string) $request->input('search'));

        $logs = CardCounseling::with(['student.dosenPA'])
            ->whereHas('student', function ($q) use ($prodiFilter, $dosenId, $angkatan, $search) {
                if ($prodiFilter !== '') {
                    $q->where('program_studi', $prodiFilter);
                }
                if ($dosenId) {
                    $q->where('id_lecturer', $dosenId);
                }
                if ($angkatan) {
                    $q->where('angkatan', $angkatan);
                }
                if ($search !== '') {
                    $q->where(function ($qs) use ($search) {
                        $qs->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%");
                    });
                }
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $dosens = User::query()
            ->whereIn('role', ['admin', 'superadmin', 'masteradmin', 'dosen', 'kaprodi', 'superuser'])
            ->when($prodiFilter !== '', fn ($q) => $q->where('program_studi', $prodiFilter))
            ->orderBy('name')
            ->get(['id', 'name', 'program_studi']);

        $angkatans = Student::query()
            ->when($prodiFilter !== '', fn ($q) => $q->where('program_studi', $prodiFilter))
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');

        $prodis = $lockedProdi
            ? collect()
            : Student::query()
                ->whereNotNull('program_studi')
                ->where('program_studi', '!=', '')
                ->distinct()
                ->orderBy('program_studi')
                ->pluck('program_studi');

        return view('admin.counseling.prodi_logs', compact(
            'logs',
            'dosens',
            'angkatans',
            'prodis',
            'prodiFilter',
            'lockedProdi',
            'dosenId',
            'angkatan',
            'search'
        ));
    }
}