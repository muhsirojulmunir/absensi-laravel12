<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceRuleController extends Controller
{
    /**
     * Tentukan prefix route sesuai role yang sedang mengakses (super-admin / pic_ramayana).
     */
    private function resolveRoutePrefix(Request $request): string
    {
        $user = Auth::user();
        $slug = $user?->role?->slug;

        if (!in_array($slug, ['super-admin', 'pic_ramayana'], true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman Aturan Absen.');
        }

        $routeName = $request->route()?->getName() ?? '';
        if (str_starts_with($routeName, 'pic_ramayana.') || $slug === 'pic_ramayana') {
            return 'pic_ramayana.attendance-rules';
        }

        return 'super-admin.attendance-rules';
    }

    /**
     * Tampilkan daftar karyawan Ramayana beserta pengaturan wajib jam kerja minimal.
     */
    public function index(Request $request): View
    {
        $routePrefix = $this->resolveRoutePrefix($request);

        $employees = User::withRole('karyawan_ramayana')
            ->where('is_active', true)
            ->with(['role', 'location', 'division'])
            ->orderBy('name')
            ->get();

        $locations = $employees
            ->map(fn($u) => $u->location?->name)
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('shared.attendance-rules.index', compact('employees', 'locations', 'routePrefix'));
    }

    /**
     * Simpan perubahan aturan minimal jam kerja karyawan Ramayana (satu atau banyak sekaligus).
     */
    public function update(Request $request): RedirectResponse
    {
        $routePrefix = $this->resolveRoutePrefix($request);

        $validated = $request->validate([
            'rules'                   => 'required|array',
            'rules.*.enforce'         => 'nullable|in:0,1,on,true,false',
            'rules.*.min_work_hours'  => 'nullable|numeric|min:1|max:24',
        ], [
            'rules.*.min_work_hours.numeric' => 'Minimal jam kerja harus berupa angka.',
            'rules.*.min_work_hours.min'     => 'Minimal jam kerja paling sedikit 1 jam.',
            'rules.*.min_work_hours.max'     => 'Minimal jam kerja maksimal 24 jam.',
        ]);

        $rulesInput = $validated['rules'];
        $targetUsers = User::withRole('karyawan_ramayana')
            ->where('is_active', true)
            ->whereIn('id', array_keys($rulesInput))
            ->get()
            ->keyBy('id');

        $updatedCount = 0;

        foreach ($rulesInput as $userId => $rule) {
            $employee = $targetUsers->get((int) $userId);
            if (!$employee) {
                continue;
            }

            $enforce = in_array((string) ($rule['enforce'] ?? '0'), ['1', 'on', 'true'], true);
            $rawHours = $rule['min_work_hours'] ?? null;
            $hours = ($rawHours !== null && $rawHours !== '')
                ? round((float) $rawHours, 1)
                : null;

            // Jika wajib jam kerja diaktifkan tapi kolom jam dikosongkan, pakai default 8 jam
            if ($enforce && ($hours === null || $hours <= 0)) {
                $hours = 8.0;
            }

            $currentEnforce = (bool) $employee->enforce_min_work_hours;
            $currentHours   = $employee->min_work_hours !== null ? round((float) $employee->min_work_hours, 1) : null;

            if ($currentEnforce !== $enforce || $currentHours !== $hours) {
                $employee->update([
                    'enforce_min_work_hours' => $enforce,
                    'min_work_hours'         => $hours,
                ]);
                $updatedCount++;
            }
        }

        $message = $updatedCount > 0
            ? "Berhasil menyimpan aturan absen untuk {$updatedCount} karyawan Ramayana."
            : 'Tidak ada perubahan aturan absen yang perlu disimpan.';

        return redirect()->route($routePrefix . '.index')->with('success', $message);
    }
}
