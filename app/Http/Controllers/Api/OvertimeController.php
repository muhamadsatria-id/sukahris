<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiException;
use App\Support\Api\ApiFormat;
use App\Support\Api\ApiResponse;
use App\Enums\ApprovalStatus;
use App\Models\Overtime;
use App\Support\OvertimeService;
use App\Support\Api\GeoGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $this->feature($request->user(), 'show_overtime', 'Lembur');

        $rows = Overtime::query()->where('employee_id', $request->user()->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest('date')->latest('id')->paginate(20);

        return $this->ok([
            'items' => $rows->getCollection()->map(fn ($o) => ApiFormat::overtime($o))->values(),
            'meta' => ['page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()],
        ]);
    }

    /** Lembur yang sedang berlangsung (jika ada) + aturan lembur. */
    public function current(Request $request): JsonResponse
    {
        $e = $request->user();
        $ongoing = Overtime::query()->where('employee_id', $e->id)->whereNotNull('start_at')->whereNull('end_at')->latest('id')->first();

        return $this->ok([
            'ongoing' => $ongoing ? ApiFormat::overtime($ongoing) : null,
            'require_pre_approval' => OvertimeService::requirePreApproval(),
            'min_minutes' => OvertimeService::minMinutes(),
            'approval_deadline_days' => OvertimeService::deadlineDays(),
        ]);
    }

    /** Absen mulai lembur (tanpa menunggu persetujuan, kecuali pra-persetujuan diaktifkan). */
    public function start(Request $request): JsonResponse
    {
        $e = $request->user();
        $this->feature($e, 'show_overtime_attendance', 'Absen lembur');
        $request->validate($this->rules());

        $geo = GeoGuard::check($e, $request, false);

        try {
            $o = OvertimeService::start($e, $geo['lat'], $geo['lng'], $this->photo($request), $geo['mock']);
        } catch (\RuntimeException $ex) {
            throw new ApiException($ex->getMessage(), 422, 'OVERTIME_START_FAILED');
        }

        return $this->ok(ApiFormat::overtime($o), 'Lembur dimulai', 201);
    }

    public function finish(Request $request, Overtime $overtime): JsonResponse
    {
        $e = $request->user();
        abort_unless($overtime->employee_id === $e->id, 404);
        $this->feature($e, 'show_overtime_attendance', 'Absen lembur');
        $request->validate($this->rules());

        $geo = GeoGuard::check($e, $request, false);

        try {
            $o = OvertimeService::finish($overtime, $geo['lat'], $geo['lng'], $this->photo($request), $geo['mock']);
        } catch (\RuntimeException $ex) {
            throw new ApiException($ex->getMessage(), 422, 'OVERTIME_FINISH_FAILED');
        }

        $msg = $o->status === ApprovalStatus::Cancelled
            ? 'Lembur selesai, tetapi durasinya kurang dari minimal sehingga tidak dihitung.'
            : 'Lembur selesai. Menunggu persetujuan atasan.';

        return $this->ok(ApiFormat::overtime($o), $msg);
    }

    /** Pengajuan lembur SEBELUM dimulai (dipakai bila pra-persetujuan diaktifkan). */
    public function requestPre(Request $request): JsonResponse
    {
        $e = $request->user();
        $this->feature($e, 'show_overtime', 'Lembur');

        $data = $request->validate(['date' => 'required|date|after_or_equal:today', 'description' => 'required|string|max:1000']);

        $o = Overtime::query()->create([
            'employee_id' => $e->id, 'source' => 'request', 'date' => $data['date'],
            'description' => $data['description'], 'status' => ApprovalStatus::Pending,
        ]);

        return $this->ok(ApiFormat::overtime($o), 'Pengajuan lembur terkirim', 201);
    }

    public function show(Request $request, Overtime $overtime): JsonResponse
    {
        abort_unless($overtime->employee_id === $request->user()->id, 404);

        return $this->ok(ApiFormat::overtime($overtime));
    }

    private function rules(): array
    {
        return [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'is_mock_location' => 'sometimes|boolean',
            'photo' => 'nullable|image|max:4096',
        ];
    }

    private function photo(Request $request): ?string
    {
        return $request->hasFile('photo') ? $request->file('photo')->store('lembur', 'public') : null;
    }
}
