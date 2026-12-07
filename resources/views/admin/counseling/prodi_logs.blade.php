@extends('admin.layouts.super-app')

@section('content')
    <div class="content-card">
        <div class="card-header">
            <div>
                <h3>Log Bimbingan PA Mahasiswa</h3>
                <p class="subtext">
                    @if($lockedProdi)
                        Menampilkan riwayat bimbingan PA seluruh mahasiswa Program Studi <strong>{{ $lockedProdi }}</strong>.
                    @else
                        Pantau riwayat bimbingan PA mahasiswa per program studi dan dosen pembimbing akademik.
                    @endif
                </p>
            </div>
            <div>
                <a href="{{ route('user.admin.main') }}" class="btn-secondary-link">
                    <i class="bi bi-person-lines-fill"></i> Lihat per Dosen PA
                </a>
            </div>
        </div>

        <div class="card-surface">
            <div class="section-title">
                <i class="bi bi-funnel"></i>
                <span>Filter & Pencarian</span>
            </div>
            <form method="GET" action="{{ route('admin.counseling.prodiLogs') }}" class="filter-form">
                <input type="text" name="search" class="search-input"
                    placeholder="Cari nama atau NIM mahasiswa..."
                    value="{{ $search ?? '' }}">

                @if(($prodis ?? collect())->isNotEmpty())
                    <select name="prodi" class="filter-select" onchange="this.form.submit()">
                        <option value="">Semua Prodi</option>
                        @foreach($prodis as $p)
                            <option value="{{ $p }}" {{ ($prodiFilter ?? '') === $p ? 'selected' : '' }}>{{ $p }}</option>
                        @endforeach
                    </select>
                @endif

                <select name="dosen_id" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua Dosen PA</option>
                    @foreach($dosens as $d)
                        <option value="{{ $d->id }}" {{ (string) ($dosenId ?? '') === (string) $d->id ? 'selected' : '' }}>
                            {{ $d->name }}
                        </option>
                    @endforeach
                </select>

                <select name="angkatan" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua Angkatan</option>
                    @foreach($angkatans as $ang)
                        <option value="{{ $ang }}" {{ (string) ($angkatan ?? '') === (string) $ang ? 'selected' : '' }}>
                            {{ $ang }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="search-btn">
                    <i class="bi bi-search"></i> Cari
                </button>
                <a href="{{ route('admin.counseling.prodiLogs') }}" class="btn-reset">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </a>
            </form>
        </div>

        @if($logs->count() > 0)
            <div class="card-surface">
                <div class="section-title">
                    <i class="bi bi-journal-text"></i>
                    <span>Riwayat Bimbingan PA ({{ $logs->total() }} catatan)</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Mahasiswa</th>
                                <th>NIM</th>
                                <th>Angkatan</th>
                                <th>Dosen PA</th>
                                <th>Sem / SKS</th>
                                <th>IP / IPK</th>
                                <th>Komentar Bimbingan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                                <tr>
                                    <td>{{ $log->tanggal ? \Carbon\Carbon::parse($log->tanggal)->translatedFormat('d M Y') : '-' }}</td>
                                    <td>{{ $log->student->nama_lengkap ?? '-' }}</td>
                                    <td>{{ $log->student->nim ?? '-' }}</td>
                                    <td>{{ $log->student->angkatan ?? '-' }}</td>
                                    <td>{{ $log->student->dosenPA->name ?? '-' }}</td>
                                    <td>Sem {{ $log->semester }} / {{ $log->sks }} SKS</td>
                                    <td>{{ $log->ip ?? '-' }} / <strong>{{ $log->ipk ?? '-' }}</strong></td>
                                    <td>{{ \Illuminate\Support\Str::limit((string) ($log->komentar ?? '-'), 70) }}</td>
                                    <td>
                                        @if($log->student)
                                            <a href="{{ route('admin.students.showCardByLecture', $log->student->id) }}" class="btn-detail">
                                                <i class="bi bi-card-list"></i> Kartu PA
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pagination-wrapper">
                    {{ $logs->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @else
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <p>Belum ada catatan bimbingan PA yang sesuai filter.</p>
            </div>
        @endif
    </div>
@endsection

@push('css')
<style>
    .content-card { display: flex; flex-direction: column; gap: 16px; }
    .card-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
    .card-header h3 { margin: 0; font-size: 20px; font-weight: 800; color: #1E293B; }
    .subtext { margin: 4px 0 0; font-size: 13px; color: #64748B; }
    .card-surface { background: #fff; border-radius: 18px; padding: 18px; box-shadow: var(--shadow); border: 1px solid rgba(255, 152, 0, 0.08); }
    .section-title { display: inline-flex; align-items: center; gap: 10px; font-weight: 800; color: #333; font-size: 14px; margin-bottom: 12px; }
    .section-title i { width: 34px; height: 34px; border-radius: 12px; background: linear-gradient(135deg, rgba(255, 152, 0, 0.18), rgba(255, 179, 71, 0.10)); color: var(--primary-orange); display: inline-flex; align-items: center; justify-content: center; font-size: 16px; }
    .filter-form { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .search-input { flex: 1; min-width: 220px; padding: 12px 15px; border: 2px solid #E0E0E0; border-radius: 10px; font-size: 14px; background: #fff; }
    .filter-select { padding: 12px 15px; border: 2px solid #E0E0E0; border-radius: 10px; font-size: 14px; min-width: 190px; background: #fff; }
    .search-btn { padding: 12px 20px; background: var(--primary-orange); color: #fff; border: none; border-radius: 10px; cursor: pointer; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; }
    .btn-reset, .btn-secondary-link { padding: 12px 16px; background: #E0E0E0; color: #444; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; }
    .btn-secondary-link { background: #FFF3E0; color: #E65100; border: 1px solid rgba(255, 152, 0, 0.25); }
    .table-responsive { width: 100%; overflow-x: auto; }
    .data-table { width: 100%; border-collapse: separate; border-spacing: 0; border-radius: 14px; overflow: hidden; border: 1px solid #F0F0F0; margin-top: 8px; font-size: 13px; }
    .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #E0E0E0; vertical-align: middle; }
    .data-table th { background: linear-gradient(135deg, #FFF3E0, #FFFBF0); font-weight: 700; color: #333; white-space: nowrap; }
    .data-table tr:hover { background: #FFFBF0; }
    .btn-detail { padding: 7px 12px; border-radius: 8px; background: var(--primary-orange); color: #fff; text-decoration: none; font-size: 12px; font-weight: 700; white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; }
    .empty-state { text-align: center; padding: 48px 16px; background: #fff; border: 1px dashed #CBD5E1; border-radius: 16px; color: #64748B; }
    .empty-state i { font-size: 36px; display: block; margin-bottom: 10px; }
    .pagination-wrapper { margin-top: 16px; }
    @media (max-width: 768px) {
        .filter-select { min-width: 160px; width: 100%; }
        .card-surface { padding: 14px; }
    }
</style>
@endpush
