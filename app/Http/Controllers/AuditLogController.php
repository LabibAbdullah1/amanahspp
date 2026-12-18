<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitasSpp;
use App\Models\Pengguna;
use App\Models\Santri;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $aksi = (string) $request->query('aksi', '');
        $tabel = trim((string) $request->query('tabel', ''));

        $logs = LogAktivitasSpp::query()
            ->when(in_array($aksi, ['INSERT', 'UPDATE', 'DELETE'], true), fn ($q) => $q->where('aksi', $aksi))
            ->when($tabel !== '', fn ($q) => $q->where('tabel_terkait', $tabel))
            ->orderByDesc('id_log')
            ->paginate(25)
            ->withQueryString();

        $santriIds = [];
        $penggunaIds = [];

        foreach ($logs as $log) {
            $parsedLama = $this->decodePayload($log->data_lama);
            $parsedBaru = $this->decodePayload($log->data_baru);
            $log->setAttribute('parsed_lama', $parsedLama);
            $log->setAttribute('parsed_baru', $parsedBaru);

            foreach ([$parsedLama, $parsedBaru] as $payload) {
                if (isset($payload['id_santri'])) {
                    $santriIds[] = (int) $payload['id_santri'];
                }
                if (isset($payload['id_pengguna'])) {
                    $penggunaIds[] = (int) $payload['id_pengguna'];
                }
            }
        }

        $santriMap = Santri::query()
            ->whereIn('id_santri', array_unique($santriIds))
            ->get()
            ->keyBy('id_santri');

        $penggunaMap = Pengguna::query()
            ->whereIn('id_pengguna', array_unique($penggunaIds))
            ->get()
            ->keyBy('id_pengguna');

        return view('audit.index', compact('logs', 'aksi', 'tabel', 'santriMap', 'penggunaMap'));
    }

    private function decodePayload(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
