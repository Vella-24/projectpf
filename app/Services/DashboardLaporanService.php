<?php

namespace App\Services;

use App\Helpers\FakultasHelper;
use App\Models\Kategori;
use App\Models\KmsKunjungan;
use App\Models\Pertanyaan;
use App\Models\PertanyaanFeedback;
use App\Models\PertanyaanLanjutan;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DashboardLaporanService
{
    /**
     * Menghasilkan seluruh data KPI, grafik, analitik lintas unit, FAQ populer, dan log penanya.
     *
     * @param array<string, mixed> $rawFilters
     */
    public function buildReport(
        string $role,
        string $userUnit,
        array $rawFilters = [],
        bool $paginateLog = true,
        int $page = 1,
        string $path = ''
    ): array {
        $filters = $this->resolveFilters($role, $userUnit, $rawFilters);
        $unitFilter = $filters['unit'];
        $startAt = $filters['start_at'];
        $endAt = $filters['end_at'];

        $kategoris = Kategori::orderBy('nama_kategori')->get();

        $visits = $this->queryVisits($unitFilter, $startAt, $endAt)
            ->get()
            ->groupBy(fn (KmsKunjungan $visit) => $visit->nrp
                ? 'nrp:' . $visit->nrp
                : ($visit->session_token ? 'session:' . $visit->session_token : 'row:' . $visit->id))
            ->map(fn (Collection $sessionVisits) => $sessionVisits->sortByDesc('updated_at')->first())
            ->values();
        $feedbacks = $this->queryFeedbacks($unitFilter, $startAt, $endAt)->get();
        $tickets = $this->queryTickets($unitFilter, $startAt, $endAt)->get();

        $kpis = $this->buildKpis($visits, $feedbacks, $tickets);
        $relevansiKategori = $this->buildRelevansiKategori($kategoris, $feedbacks);
        $pertanyaanPerluPerbaikan = $this->buildPertanyaanPerluPerbaikan($feedbacks, $unitFilter);
        $ringkasanUnitTujuan = $this->buildRingkasanUnitTujuan($tickets);
        $sebaranUmum = $this->buildSebaranUmum($tickets);
        $analitikKanal = $this->buildAnalitikKanal($tickets);
        $trenHarian = $this->buildTrenHarian($visits, $tickets, $startAt, $endAt);
        $topKeywords = $this->buildTopKeywords($visits);
        $topFaqs = $this->buildTopFaqs($visits, $feedbacks, $tickets, $unitFilter);
        $topPenanya = $this->buildTopPenanya($tickets);
        $logItems = $this->buildLogRows($tickets);

        $logPaginator = null;
        if ($paginateLog) {
            $perPage = 10;
            $currentPage = max(1, $page);
            $slice = $logItems->slice(($currentPage - 1) * $perPage, $perPage)->values();
            $logPaginator = new LengthAwarePaginator(
                $slice,
                $logItems->count(),
                $perPage,
                $currentPage,
                ['path' => $path ?: url()->current()]
            );
        }

        return [
            'filters' => $filters,
            'kategoris' => $kategoris,
            'daftar_fakultas' => FakultasHelper::getAll(),
            'kpis' => $kpis,
            'relevansi_kategori' => $relevansiKategori,
            'pertanyaan_perlu_perbaikan' => $pertanyaanPerluPerbaikan,
            'ringkasan_unit_tujuan' => $ringkasanUnitTujuan,
            'sebaran_umum' => $sebaranUmum,
            'sebaran_lintas_unit' => $sebaranUmum,
            'analitik_kanal' => $analitikKanal,
            'tren_harian' => $trenHarian,
            'top_keywords' => $topKeywords,
            'top_faqs' => $topFaqs,
            'top_penanya' => $topPenanya,
            'log_pertanyaan' => $logPaginator,
            'log_pertanyaan_export' => $logItems->values()->all(),
        ];
    }

    /**
     * @param array<string, mixed> $rawFilters
     * @return array<string, mixed>
     */
    public function resolveFilters(string $role, string $userUnit, array $rawFilters): array
    {
        $isValidator = $role === 'validator';
        $requestedUnit = trim((string) ($rawFilters['unit'] ?? 'semua'));

        if ($isValidator) {
            $unit = $userUnit ?: 'umum';
        } elseif ($requestedUnit === 'semua' || FakultasHelper::isValidKode($requestedUnit)) {
            $unit = $requestedUnit;
        } else {
            $unit = 'semua';
        }

        $periode = (string) ($rawFilters['periode'] ?? '');

        $hasExplicitDates = array_key_exists('start_date', $rawFilters) || array_key_exists('end_date', $rawFilters);
        $rawStart = trim((string) ($rawFilters['start_date'] ?? ''));
        $rawEnd = trim((string) ($rawFilters['end_date'] ?? ''));

        $startAt = null;
        $endAt = null;

        if ($periode === 'semua') {
            $startAt = null;
            $endAt = null;
        } elseif ($hasExplicitDates) {
            $startAt = $rawStart !== '' ? Carbon::parse($rawStart)->startOfDay() : null;
            $endAt = $rawEnd !== '' ? Carbon::parse($rawEnd)->endOfDay() : null;
        } else {
            $days = match ($periode) {
                '7' => 6,
                '90' => 89,
                default => 29,
            };
            $startAt = now()->subDays($days)->startOfDay();
            $endAt = now()->endOfDay();
        }

        if ($startAt && $endAt && $startAt->gt($endAt)) {
            [$startAt, $endAt] = [$endAt->copy()->startOfDay(), $startAt->copy()->endOfDay()];
        }

        $unitLabel = $unit === 'semua'
            ? 'Semua Unit & Fakultas (Universitas)'
            : ($unit === 'umum' ? 'Unit Umum (Pusat)' : FakultasHelper::getNamaByKode($unit, true));

        $periodeLabel = match (true) {
            $startAt && $endAt => $startAt->format('d/m/Y') . ' - ' . $endAt->format('d/m/Y'),
            $startAt !== null => 'Mulai ' . $startAt->format('d/m/Y'),
            $endAt !== null => 'Hingga ' . $endAt->format('d/m/Y'),
            default => 'Semua Waktu',
        };

        $scopeMode = match (true) {
            $unit === 'semua' => 'semua',
            $unit === 'umum' => 'umum',
            default => 'fakultas',
        };

        return [
            'role' => $role,
            'role_label' => $isValidator ? 'Validator Unit' : 'Super Admin',
            'is_validator' => $isValidator,
            'scope_mode' => $scopeMode,
            'unit' => $unit,
            'unit_label' => $unitLabel,
            'periode' => $periode,
            'start_date' => $startAt?->toDateString() ?? '',
            'end_date' => $endAt?->toDateString() ?? '',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'periode_label' => $periodeLabel,
        ];
    }

    private function queryVisits(string $unit, ?Carbon $startAt, ?Carbon $endAt)
    {
        $query = KmsKunjungan::query();

        if ($unit !== 'semua') {
            $query->where(function ($q) use ($unit) {
                $q->where('unit_tujuan', $unit)
                  ->orWhere('fakultas_asal', $unit);
            });
        }

        $this->applyDateRange($query, 'updated_at', $startAt, $endAt);

        return $query;
    }

    private function queryFeedbacks(string $unit, ?Carbon $startAt, ?Carbon $endAt)
    {
        $query = PertanyaanFeedback::with(['pertanyaan.kategori', 'kategori']);

        if ($unit !== 'semua') {
            $query->where('unit_faq', $unit);
        }

        $this->applyDateRange($query, 'created_at', $startAt, $endAt);

        return $query;
    }

    private function queryTickets(string $unit, ?Carbon $startAt, ?Carbon $endAt)
    {
        $query = PertanyaanLanjutan::with(['pertanyaan.kategori', 'faqBaru.kategori', 'kategori'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($unit !== 'semua') {
            $query->where('fakultas', $unit);
        }

        $this->applyDateRange($query, 'created_at', $startAt, $endAt);

        return $query;
    }

    private function applyDateRange($query, string $column, ?Carbon $startAt, ?Carbon $endAt): void
    {
        if ($startAt) {
            $query->where($column, '>=', $startAt);
        }
        if ($endAt) {
            $query->where($column, '<=', $endAt);
        }
    }

    private function buildKpis(Collection $visits, Collection $feedbacks, Collection $tickets): array
    {
        $totalSesiUnik = $visits->count();
        $penggunaNrpUnik = $visits->pluck('nrp')->filter()->unique()->count();
        $sesiTanpaNrpUnik = $visits
            ->filter(fn ($visit) => !$visit->nrp)
            ->map(fn ($visit) => $visit->session_token ?: 'row-' . $visit->id)
            ->unique()
            ->count();

        $totalPertanyaan = $tickets->count();
        $pertanyaanSelesai = $tickets
            ->whereIn('status', [PertanyaanLanjutan::DIJAWAB, PertanyaanLanjutan::DITUTUP])
            ->count();
        $pertanyaanMenunggu = $totalPertanyaan - $pertanyaanSelesai;

        $yaCount = $feedbacks->where('membantu', true)->count();
        $tidakCount = $feedbacks->where('membantu', false)->count();
        $fbTotal = $yaCount + $tidakCount;
        $kepuasan = $fbTotal > 0 ? round(($yaCount / $fbTotal) * 100, 1) : 0.0;

        $byOrigin = $tickets
            ->groupBy(fn ($t) => $t->asal_fakultas_kode ?: 'lainnya')
            ->map->count()
            ->sortDesc();

        $topKode = null;
        $topCount = 0;
        if ($byOrigin->isNotEmpty()) {
            $topKode = (string) $byOrigin->keys()->first();
            $topCount = (int) $byOrigin->first();
            $topPct = $totalPertanyaan > 0 ? round(($topCount / $totalPertanyaan) * 100, 1) : 0.0;
        } else {
            $visitOrigin = $visits
                ->whereNotNull('fakultas_asal')
                ->groupBy('fakultas_asal')
                ->map->count()
                ->sortDesc();
            $topKode = $visitOrigin->isNotEmpty() ? (string) $visitOrigin->keys()->first() : null;
            $topCount = 0;
            $topPct = 0.0;
        }

        $topNama = $topKode && FakultasHelper::isValidKode($topKode)
            ? FakultasHelper::getNamaByKode($topKode, true)
            : ($topKode === 'lainnya' ? 'Umum / Non-NRP' : 'Belum Ada Data');

        return [
            'total_kunjungan' => $totalSesiUnik,
            'total_pengunjung_unik' => $totalSesiUnik,
            'pengguna_nrp_unik' => $penggunaNrpUnik,
            'sesi_tanpa_nrp_unik' => $sesiTanpaNrpUnik,
            'total_pertanyaan_diajukan' => $totalPertanyaan,
            'pertanyaan_selesai' => $pertanyaanSelesai,
            'pertanyaan_menunggu' => $pertanyaanMenunggu,
            'feedback_ya' => $yaCount,
            'feedback_tidak' => $tidakCount,
            'feedback_total' => $fbTotal,
            'tingkat_kepuasan' => $kepuasan,
            'fakultas_teraktif' => [
                'kode' => $topKode,
                'nama' => $topNama,
                'total_pertanyaan' => $topCount,
                'persentase' => $topPct,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildRelevansiKategori(Collection $kategoris, Collection $feedbacks): array
    {
        $rows = [];

        foreach ($kategoris as $cat) {
            $catFb = $feedbacks->where('kategori_id', $cat->id);
            $ya = $catFb->where('membantu', true)->count();
            $tidak = $catFb->where('membantu', false)->count();
            $total = $ya + $tidak;
            $pct = $total > 0 ? round(($ya / $total) * 100, 1) : 0.0;

            [$statusLabel, $badgeClass] = match (true) {
                $total === 0 => ['Belum Ada Data', 'bg-gray-100 text-gray-600 border-gray-200'],
                $pct < 70 || $tidak > $ya => ['Perlu Perbaikan', 'bg-rose-50 text-rose-700 border-rose-200'],
                $pct < 85 => ['Cukup Relevan', 'bg-amber-50 text-amber-700 border-amber-200'],
                default => ['Sangat Relevan', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            };

            $rows[] = [
                'kategori_id' => $cat->id,
                'nama_kategori' => $cat->nama_kategori,
                'ya' => $ya,
                'tidak' => $tidak,
                'total' => $total,
                'kepuasan_pct' => $pct,
                'status_relevansi' => $statusLabel,
                'badge_class' => $badgeClass,
            ];
        }

        usort($rows, fn ($a, $b) => [$b['tidak'], $b['total']] <=> [$a['tidak'], $a['total']]);

        return $rows;
    }

    /**
     * Daftar pertanyaan dengan klik "Tidak Membantu" terbanyak untuk bahan perbaikan konten.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildPertanyaanPerluPerbaikan(Collection $feedbacks, string $unitFilter): array
    {
        $grouped = $feedbacks->groupBy('pertanyaan_id');
        $rows = [];

        foreach ($grouped as $faqId => $fbList) {
            $tidak = $fbList->where('membantu', false)->count();
            if ($tidak === 0) {
                continue;
            }
            $ya = $fbList->where('membantu', true)->count();
            $total = $ya + $tidak;
            $faq = $fbList->first()?->pertanyaan;
            if (!$faq) {
                continue;
            }

            if ($unitFilter !== 'semua' && ($faq->fakultas ?: 'umum') !== $unitFilter) {
                continue;
            }

            $rows[] = [
                'id' => $faq->id,
                'judul_pertanyaan' => $faq->judul_pertanyaan,
                'kategori_nama' => $faq->kategori->nama_kategori ?? 'Umum',
                'unit_kode' => $faq->fakultas ?: 'umum',
                'unit_nama' => $faq->nama_fakultas,
                'ya' => $ya,
                'tidak' => $tidak,
                'total' => $total,
                'kepuasan_pct' => $total > 0 ? round(($ya / $total) * 100, 1) : 0.0,
            ];
        }

        usort($rows, fn ($a, $b) => [$b['tidak'], $a['kepuasan_pct']] <=> [$a['tidak'], $a['kepuasan_pct']]);

        return array_slice($rows, 0, 5);
    }

    /**
     * Sebaran fakultas asal mahasiswa khusus yang mengajukan pertanyaan ke Unit Umum (Pusat).
     * Untuk unit Fakultas, seluruh penanya memang berasal dari fakultas tersebut sehingga tidak bersifat lintas unit.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildSebaranUmum(Collection $tickets): array
    {
        $umumTickets = $tickets->filter(fn ($t) => ($t->fakultas ?: 'umum') === 'umum');
        if ($umumTickets->isEmpty()) {
            return [];
        }

        $totalUmum = $umumTickets->count();
        $grouped = $umumTickets->groupBy(fn ($t) => $t->asal_fakultas_kode ?: 'non_nrp');
        $rows = [];

        foreach ($grouped as $asalKode => $items) {
            $lanjutanCount = $items->filter(fn ($t) => $t->kanal === 'lanjutan_faq' || ($t->kanal === null && $t->pertanyaan_id !== null))->count();
            $ajukanCount = $items->count() - $lanjutanCount;
            $selesaiCount = $items->whereIn('status', [PertanyaanLanjutan::DIJAWAB, PertanyaanLanjutan::DITUTUP])->count();

            $rows[] = [
                'asal_kode' => $asalKode,
                'asal_nama' => $asalKode === 'non_nrp' ? 'Non-NRP / Umum' : FakultasHelper::getNamaByKode((string) $asalKode),
                'lanjutan_count' => $lanjutanCount,
                'ajukan_count' => $ajukanCount,
                'selesai_count' => $selesaiCount,
                'total' => $items->count(),
                'persentase' => round(($items->count() / $totalUmum) * 100, 1),
            ];
        }

        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

        return $rows;
    }

    /**
     * Ringkasan beban pertanyaan masuk untuk seluruh 10 unit (Unit Umum + 9 Fakultas)
     * lengkap dengan pemecahan kanal Lanjutan FAQ (Tidak Membantu) vs Ajukan Pertanyaan Baru.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildRingkasanUnitTujuan(Collection $tickets): array
    {
        $grouped = $tickets->groupBy(fn ($t) => $t->fakultas ?: 'umum');
        $unitCodes = array_merge(['umum'], array_keys(FakultasHelper::getAll()));
        $rows = [];

        foreach ($unitCodes as $unitKode) {
            $unitTickets = $grouped->get($unitKode, collect());
            $isUmum = $unitKode === 'umum';
            $byAsal = $unitTickets->groupBy(fn ($t) => $t->asal_fakultas_kode ?: 'non_nrp')
                ->map->count()
                ->sortDesc();

            $topAsalKode = $byAsal->isNotEmpty() ? (string) $byAsal->keys()->first() : null;
            $topAsalCount = $byAsal->isNotEmpty() ? (int) $byAsal->first() : 0;
            $topAsalNama = match ($topAsalKode) {
                null => '-',
                'non_nrp' => 'Non-NRP',
                default => FakultasHelper::getNamaByKode($topAsalKode),
            };

            $lanjutanCount = $unitTickets->filter(fn ($t) => $t->kanal === 'lanjutan_faq' || ($t->kanal === null && $t->pertanyaan_id !== null))->count();
            $ajukanCount = $unitTickets->count() - $lanjutanCount;
            $selesaiCount = $unitTickets->whereIn('status', [PertanyaanLanjutan::DIJAWAB, PertanyaanLanjutan::DITUTUP])->count();

            $rows[] = [
                'unit_kode' => $unitKode,
                'is_umum' => $isUmum,
                'unit_nama' => $isUmum ? 'Unit Umum (Pusat)' : FakultasHelper::getNamaByKode($unitKode),
                'unit_tipe' => $isUmum ? 'Unit Penunjang' : 'Fakultas / Prodi',
                'total' => $unitTickets->count(),
                'lanjutan_count' => $lanjutanCount,
                'ajukan_count' => $ajukanCount,
                'selesai_count' => $selesaiCount,
                'top_asal_nama' => $topAsalNama,
                'top_asal_count' => $topAsalCount,
            ];
        }

        usort($rows, fn ($a, $b) => [$b['total'], $b['is_umum'] ? 1 : 0] <=> [$a['total'], $a['is_umum'] ? 1 : 0]);

        return $rows;
    }

    /**
     * Analitik distribusi kanal masuk dan tindak lanjut penyelesaian pertanyaan.
     *
     * @return array<string, mixed>
     */
    private function buildAnalitikKanal(Collection $tickets): array
    {
        $total = $tickets->count();
        $lanjutanCount = $tickets->filter(fn ($t) => $t->kanal === 'lanjutan_faq' || ($t->kanal === null && $t->pertanyaan_id !== null))->count();
        $ajukanCount = $total - $lanjutanCount;
        $selesaiCount = $tickets->whereIn('status', [PertanyaanLanjutan::DIJAWAB, PertanyaanLanjutan::DITUTUP])->count();

        $faqBaru = $tickets->where('jenis_tindak_lanjut', 'faq_baru')->count();
        $perbaruiFaqAsal = $tickets->where('jenis_tindak_lanjut', 'perbarui_faq_asal')->count();
        $emailPersonal = $tickets->where('jenis_tindak_lanjut', 'email')->count();
        $ditutup = $tickets->filter(fn ($t) => (int) $t->status === PertanyaanLanjutan::DITUTUP || $t->jenis_tindak_lanjut === 'ditutup')->count();
        $menunggu = $tickets->whereIn('status', [PertanyaanLanjutan::BARU, PertanyaanLanjutan::SEDANG_DITANGANI])->count();

        $pct = fn (int $count): float => $total > 0 ? round(($count / $total) * 100, 1) : 0.0;

        $tindakLanjutRows = [
            [
                'label' => 'Dijadikan FAQ Baru',
                'keterangan' => 'Pertanyaan mahasiswa dirumuskan menjadi FAQ baru untuk divalidasi.',
                'total' => $faqBaru,
                'persentase' => $pct($faqBaru),
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            [
                'label' => 'Pembaruan FAQ Asal',
                'keterangan' => 'Jawaban FAQ lama diperbarui agar lebih lengkap bagi mahasiswa berikutnya.',
                'total' => $perbaruiFaqAsal,
                'persentase' => $pct($perbaruiFaqAsal),
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
            ],
            [
                'label' => 'Dibalas via Email Personal',
                'keterangan' => 'Pertanyaan spesifik kasus individu dijawab langsung ke email mahasiswa.',
                'total' => $emailPersonal,
                'persentase' => $pct($emailPersonal),
                'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            ],
            [
                'label' => 'Ditutup dengan Catatan',
                'keterangan' => 'Tiket ditutup dengan alasan tercatat (duplikat/tidak relevan).',
                'total' => $ditutup,
                'persentase' => $pct($ditutup),
                'badge_class' => 'bg-gray-100 text-gray-700 border-gray-200',
            ],
            [
                'label' => 'Menunggu / Sedang Ditangani',
                'keterangan' => 'Tiket baru atau masih dalam proses penyusunan jawaban oleh Data Entry.',
                'total' => $menunggu,
                'persentase' => $pct($menunggu),
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
            ],
        ];

        return [
            'total' => $total,
            'lanjutan_count' => $lanjutanCount,
            'lanjutan_pct' => $pct($lanjutanCount),
            'ajukan_count' => $ajukanCount,
            'ajukan_pct' => $pct($ajukanCount),
            'selesai_count' => $selesaiCount,
            'selesai_pct' => $pct($selesaiCount),
            'tindak_lanjut_rows' => $tindakLanjutRows,
        ];
    }

    /**
     * Tren kunjungan dan pertanyaan masuk per tanggal/bulan untuk scope unit tunggal (Fakultas).
     *
     * @return array<int, array{key: string, label: string, kunjungan: int, pertanyaan: int}>
     */
    private function buildTrenHarian(Collection $visits, Collection $tickets, ?Carbon $startAt, ?Carbon $endAt): array
    {
        $allDates = $visits->pluck('updated_at')
            ->merge($tickets->pluck('created_at'))
            ->filter()
            ->map(fn ($d) => Carbon::parse($d));

        if ($allDates->isEmpty()) {
            return [];
        }

        $minDate = $startAt?->copy() ?? $allDates->min()->copy();
        $maxDate = $endAt?->copy() ?? $allDates->max()->copy();
        $useMonthly = $minDate->diffInDays($maxDate) > 45;
        $keyFormat = $useMonthly ? 'Y-m' : 'Y-m-d';
        $labelFormat = $useMonthly ? 'M Y' : 'd/m';

        $visitCounts = $visits
            ->filter(fn ($v) => $v->updated_at !== null)
            ->groupBy(fn ($v) => Carbon::parse($v->updated_at)->format($keyFormat))
            ->map->count();

        $ticketCounts = $tickets
            ->filter(fn ($t) => $t->created_at !== null)
            ->groupBy(fn ($t) => Carbon::parse($t->created_at)->format($keyFormat))
            ->map->count();

        $keys = $visitCounts->keys()->merge($ticketCounts->keys())->unique()->sort()->values();
        $rows = [];

        foreach ($keys as $k) {
            $parsed = $useMonthly ? Carbon::createFromFormat('Y-m', $k)->startOfMonth() : Carbon::createFromFormat('Y-m-d', $k);
            $rows[] = [
                'key' => $k,
                'label' => $parsed ? $parsed->translatedFormat($labelFormat) : $k,
                'kunjungan' => (int) ($visitCounts[$k] ?? 0),
                'pertanyaan' => (int) ($ticketCounts[$k] ?? 0),
            ];
        }

        return array_slice($rows, -12);
    }

    /**
     * @return array<int, array{kata_kunci: string, jumlah_cari: int, terakhir_dicari: string}>
     */
    private function buildTopKeywords(Collection $visits): array
    {
        $grouped = $visits
            ->filter(fn ($v) => trim((string) $v->kata_kunci) !== '')
            ->groupBy(fn ($v) => mb_strtolower(trim((string) $v->kata_kunci), 'UTF-8'));

        $rows = [];
        foreach ($grouped as $kw => $items) {
            $latest = $items->max('updated_at');
            $rows[] = [
                'kata_kunci' => (string) $kw,
                'jumlah_cari' => $items->count(),
                'terakhir_dicari' => $latest ? Carbon::parse($latest)->format('d/m/Y H:i') : '-',
            ];
        }

        usort($rows, fn ($a, $b) => $b['jumlah_cari'] <=> $a['jumlah_cari']);

        return array_slice($rows, 0, 10);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildTopFaqs(
        Collection $visits,
        Collection $feedbacks,
        Collection $tickets,
        string $unitFilter
    ): array {
        $visitCounts = $visits->whereNotNull('pertanyaan_id')->groupBy('pertanyaan_id')->map->count();
        $ticketCounts = $tickets->whereNotNull('pertanyaan_id')->groupBy('pertanyaan_id')->map->count();
        $fbByFaq = $feedbacks->groupBy('pertanyaan_id');

        $allFaqIds = $visitCounts->keys()
            ->merge($ticketCounts->keys())
            ->merge($fbByFaq->keys())
            ->unique()
            ->values();

        if ($allFaqIds->isEmpty()) {
            return [];
        }

        $faqQuery = Pertanyaan::with('kategori')
            ->whereIn('id', $allFaqIds)
            ->where('status', Pertanyaan::DISETUJUI);

        if ($unitFilter !== 'semua') {
            $faqQuery->where('fakultas', $unitFilter);
        }

        $faqs = $faqQuery->get();
        $rows = [];

        foreach ($faqs as $faq) {
            $vCount = (int) ($visitCounts[$faq->id] ?? 0);
            $tCount = (int) ($ticketCounts[$faq->id] ?? 0);
            $fbList = $fbByFaq->get($faq->id, collect());
            $ya = $fbList->where('membantu', true)->count();
            $tidak = $fbList->where('membantu', false)->count();
            $fbTotal = $ya + $tidak;

            $rows[] = [
                'id' => $faq->id,
                'judul_pertanyaan' => $faq->judul_pertanyaan,
                'nama_fakultas' => $faq->fakultas === 'umum' ? 'Unit Umum (Pusat)' : $faq->nama_fakultas,
                'nama_kategori' => $faq->kategori->nama_kategori ?? 'Umum',
                'views_count' => $vCount,
                'lanjutan_count' => $tCount,
                'feedback_ya' => $ya,
                'feedback_tidak' => $tidak,
                'total_interaksi' => $vCount + $tCount + $fbTotal,
                'kepuasan_pct' => $fbTotal > 0 ? round(($ya / $fbTotal) * 100, 1) : 100.0,
            ];
        }

        usort($rows, fn ($a, $b) => [$b['total_interaksi'], $b['lanjutan_count']] <=> [$a['total_interaksi'], $a['lanjutan_count']]);

        return array_slice($rows, 0, 10);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildTopPenanya(Collection $tickets): array
    {
        $grouped = $tickets->filter(fn ($t) => trim((string) $t->nrp) !== '')
            ->groupBy('nrp');

        $rows = [];
        foreach ($grouped as $nrp => $list) {
            $first = $list->first();
            $topKanal = $list->groupBy(fn ($t) => $t->kanal_label)
                ->map->count()
                ->sortDesc()
                ->keys()
                ->first();

            $rows[] = [
                'nrp' => (string) $nrp,
                'nama_mahasiswa' => $list->pluck('nama_mahasiswa')->filter()->first() ?: 'Mahasiswa UBAYA',
                'asal_fakultas' => $first?->asal_fakultas_nama ?? 'Tidak Diketahui',
                'total_pertanyaan' => $list->count(),
                'selesai' => $list->whereIn('status', [PertanyaanLanjutan::DIJAWAB, PertanyaanLanjutan::DITUTUP])->count(),
                'kanal_utama' => (string) ($topKanal ?: '-'),
            ];
        }

        usort($rows, fn ($a, $b) => $b['total_pertanyaan'] <=> $a['total_pertanyaan']);

        return array_slice($rows, 0, 8);
    }

    private function buildLogRows(Collection $tickets): Collection
    {
        return $tickets->map(function (PertanyaanLanjutan $t) {
            $kategoriNama = $t->kategori?->nama_kategori
                ?? $t->pertanyaan?->kategori?->nama_kategori
                ?? $t->faqBaru?->kategori?->nama_kategori
                ?? 'Umum / Lainnya';

            $tindakLanjutLabel = match ($t->jenis_tindak_lanjut) {
                'email' => 'Email Personal',
                'faq_baru' => 'Dijadikan FAQ Baru',
                'perbarui_faq_asal' => 'Pembaruan FAQ Asal',
                'ditutup' => 'Ditutup',
                default => '-',
            };

            return [
                'id' => $t->id,
                'nrp' => $t->nrp ?: '-',
                'nama_mahasiswa' => $t->nama_mahasiswa ?: 'Mahasiswa UBAYA',
                'asal_fakultas' => $t->asal_fakultas_nama,
                'unit_tujuan' => $t->fakultas === 'umum' ? 'Unit Umum (Pusat)' : $t->nama_fakultas,
                'jenis' => $t->pertanyaan_id ? 'Pertanyaan Lanjutan FAQ' : 'Pertanyaan Baru',
                'isi_pertanyaan' => $t->isi_pertanyaan_bersih,
                'kategori_nama' => $kategoriNama,
                'kanal_label' => $t->kanal_label,
                'status' => (int) $t->status,
                'status_label' => $t->status_label,
                'tindak_lanjut_label' => $tindakLanjutLabel,
                'created_at' => $t->created_at ? $t->created_at->format('d/m/Y H:i') : '-',
            ];
        });
    }
}
