<?php

namespace App\Services;

use App\Models\FarmerData;
use App\Models\Node;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class EngineeringKnowledgeService
{
    protected string $workbookPath;

    /**
     * Cache in-memory per request agar tidak membaca ulang workbook/cache berkali-kali.
     */
    protected ?array $workbookDataCache = null;

    /**
     * Index in-memory untuk mempercepat pencocokan Rule Base & Reasoning.
     */
    protected ?array $reasoningIndex = null;

    /**
     * Cache hasil parsing kondisi IF (PROGRAM) per request.
     */
    protected array $parsedProgramCache = [];

    /**
     * Delapan parameter sensor yang digunakan.
     */
    protected array $allowedParameters = [
        'moisture',
        'ph',
        'nitrogen',
        'phosphorus',
        'potassium',
        'air_temperature',
        'air_humidity',
        'rainfall',
    ];

    /**
     * Daftar 5 parameter tanah.
     */
    protected array $soilParameterKeys = [
        'moisture',
        'ph',
        'nitrogen',
        'phosphorus',
        'potassium',
    ];

    /**
     * Daftar 3 parameter cuaca.
     */
    protected array $weatherParameterKeys = [
        'air_humidity',
        'air_temperature',
        'rainfall',
    ];

    public function __construct()
    {
        $this->workbookPath = storage_path(
            'app/knowledge/engineering knownladge.xlsx'
        );
    }

    /**
     * Kunci cache berbasis metadata file agar otomatis diperbarui saat file Excel berubah.
     */
    protected function getWorkbookCacheKey(): string
    {
        clearstatcache(true, $this->workbookPath);
        $mtime = @filemtime($this->workbookPath) ?: 0;
        $size = @filesize($this->workbookPath) ?: 0;

        return 'ek_new_workbook_' . md5($this->workbookPath . '|' . $mtime . '|' . $size);
    }

    /**
     * Hapus cache workbook.
     */
    public function clearCache(): void
    {
        $this->workbookDataCache = null;
        $this->reasoningIndex = null;
        $this->parsedProgramCache = [];

        $activeKey = Cache::get('ek_new_workbook_active_key');
        if (is_string($activeKey) && $activeKey !== '') {
            Cache::forget($activeKey);
        }
        Cache::forget('ek_new_workbook_active_key');
        Cache::forget('ek_new_workbook');
        Cache::forget($this->getWorkbookCacheKey());
    }

    /**
     * Normalisasi nama kolom Excel.
     * Contoh: "Reasoning " menjadi "reasoning".
     */
    protected function normalizeHeader(string $header): string
    {
        return preg_replace(
            '/[^a-z0-9]/',
            '',
            strtolower(trim($header))
        );
    }

    /**
     * Ambil isi kolom berdasarkan nama header.
     */
    protected function getColumnValue(
        array $row,
        array $aliases,
        $default = null
    ) {
        foreach ($row as $key => $value) {
            $normalizedKey = $this->normalizeHeader((string) $key);

            foreach ($aliases as $alias) {
                if (
                    $normalizedKey ===
                    $this->normalizeHeader($alias)
                ) {
                    return $value;
                }
            }
        }

        return $default;
    }

    /**
     * Membaca tiga sheet workbook Engineering Knowledge secara dinamis.
     */
    public function getNewWorkbookData(): array
    {
        clearstatcache(true, $this->workbookPath);
        $cacheKey = $this->getWorkbookCacheKey();

        if ($this->workbookDataCache !== null && Cache::get('ek_new_workbook_active_key') === $cacheKey) {
            return $this->workbookDataCache;
        }

        if (!file_exists($this->workbookPath) || (int) @filesize($this->workbookPath) <= 0) {
            throw new \RuntimeException(
                'File engineering knownladge.xlsx tidak ditemukan atau kosong di storage/app/knowledge.'
            );
        }

        $previousKey = Cache::get('ek_new_workbook_active_key');
        if (is_string($previousKey) && $previousKey !== '' && $previousKey !== $cacheKey) {
            Cache::forget($previousKey);
            $this->workbookDataCache = null;
            $this->reasoningIndex = null;
            $this->parsedProgramCache = [];
        }

        $this->workbookDataCache = Cache::remember(
            $cacheKey,
            86400 * 7,
            function () {
                $sheetAliases = [
                    'knownladge base' => ['knownladge base', 'knowledge base'],
                    'rule base' => ['rule base'],
                    'reasoning' => ['reasoning'],
                ];

                $reader = IOFactory::createReaderForFile($this->workbookPath);
                $availableSheets = method_exists($reader, 'listWorksheetNames')
                    ? $reader->listWorksheetNames($this->workbookPath)
                    : array_keys($sheetAliases);

                $resolvedSheets = [];
                foreach ($sheetAliases as $canonical => $candidates) {
                    $foundName = null;
                    foreach ($availableSheets as $actualName) {
                        $normalizedActual = strtolower(trim((string) $actualName));
                        if (in_array($normalizedActual, $candidates, true)) {
                            $foundName = $actualName;
                            break;
                        }
                    }

                    if ($foundName === null) {
                        throw new \RuntimeException(
                            "Sheet '{$canonical}' tidak ditemukan."
                        );
                    }

                    $resolvedSheets[$canonical] = $foundName;
                }

                if (method_exists($reader, 'setLoadSheetsOnly')) {
                    $reader->setLoadSheetsOnly(array_values($resolvedSheets));
                }
                if (method_exists($reader, 'setReadFilter')) {
                    $reader->setReadFilter(new class implements IReadFilter {
                        public function readCell($columnAddress, $row, $worksheetName = ''): bool
                        {
                            return Coordinate::columnIndexFromString($columnAddress) <= 20;
                        }
                    });
                }

                $spreadsheet = $reader->load($this->workbookPath);

                $result = [];

                foreach ($resolvedSheets as $canonical => $actualName) {
                    $sheet = $spreadsheet->getSheetByName($actualName);

                    if (!$sheet) {
                        $spreadsheet->disconnectWorksheets();
                        unset($spreadsheet);
                        throw new \RuntimeException(
                            "Sheet '{$actualName}' tidak ditemukan."
                        );
                    }

                    $rows = $sheet->toArray(
                        null,
                        true,
                        true,
                        false
                    );

                    if (empty($rows)) {
                        $result[$canonical] = [];
                        continue;
                    }

                    $headers = array_map(
                        fn ($header) => trim((string) $header),
                        array_shift($rows)
                    );

                    $data = [];

                    foreach ($rows as $row) {
                        $record = [];

                        foreach ($headers as $index => $header) {
                            if ($header === '') {
                                continue;
                            }

                            $record[$header] = $row[$index] ?? null;
                        }

                        $hasValue = count(array_filter(
                            $record,
                            fn ($value) =>
                                $value !== null &&
                                trim((string) $value) !== ''
                        ));

                        if ($hasValue > 0) {
                            $data[] = $record;
                        }
                    }

                    $result[$canonical] = $data;
                }

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                return $result;
            }
        );

        Cache::forever('ek_new_workbook_active_key', $cacheKey);

        return $this->workbookDataCache;
    }

    /**
     * Normalisasi nama parameter sensor.
     */
    public function normalizeParamKey(string $name): string
    {
        $name = strtolower(trim($name));

        // Parameter harus diperiksa dari nama paling spesifik dahulu.
        if (
            str_contains($name, 'air temperature') ||
            str_contains($name, 'suhu udara')
        ) {
            return 'air_temperature';
        }

        if (
            str_contains($name, 'air humidity') ||
            str_contains($name, 'kelembapan udara') ||
            str_contains($name, 'kelembaban udara') ||
            str_contains($name, 'humidity') ||
            preg_match('/\b(rh|hum)\b/i', $name)
        ) {
            return 'air_humidity';
        }

        if (
            str_contains($name, 'soil moisture') ||
            str_contains($name, 'kelembapan tanah') ||
            str_contains($name, 'kelembaban tanah') ||
            str_contains($name, 'moisture')
        ) {
            return 'moisture';
        }

        if (
            str_contains($name, 'rainfall') ||
            str_contains($name, 'cumulative rainfall') ||
            str_contains($name, 'curah hujan') ||
            preg_match('/\b(rain|hujan)\b/i', $name)
        ) {
            return 'rainfall';
        }

        if (
            str_contains($name, 'nitrogen') ||
            $name === 'n'
        ) {
            return 'nitrogen';
        }

        if (
            str_contains($name, 'phosphorus') ||
            str_contains($name, 'fosfor') ||
            $name === 'p'
        ) {
            return 'phosphorus';
        }

        if (
            str_contains($name, 'potassium') ||
            str_contains($name, 'kalium') ||
            $name === 'k'
        ) {
            return 'potassium';
        }

        if (
            str_contains($name, 'ph') ||
            str_contains($name, 'soil ph')
        ) {
            return 'ph';
        }

        /*
         * Temperature tanpa kata "Air" tidak dimasukkan
         * sebagai air_temperature karena Excel membedakan
         * Temperature dan Air Temperature.
         */
        if (
            str_contains($name, 'temperature') ||
            str_contains($name, 'suhu')
        ) {
            return 'soil_temperature';
        }

        return preg_replace('/[^a-z0-9_]/', '_', $name);
    }

    /**
     * Tentukan key parameter dari device berdasarkan nama maupun value_path.
     * Pada konteks Weather Sensor, "temperature"/"temp"/"suhu" dipetakan ke air_temperature.
     */
    protected function resolveDeviceParamKey($device, bool $isWeatherContext = false): ?string
    {
        $candidates = [
            (string) ($device->name ?? ''),
            (string) ($device->value_path ?? ''),
        ];

        foreach ($candidates as $raw) {
            $rawTrim = trim($raw);
            if ($rawTrim === '') {
                continue;
            }

            // Ambil segmen terakhir jika value_path berbentuk path bertingkat (mis. weather.temp)
            $segments = preg_split('/[.\[\]\/]+/', $rawTrim);
            $lastSeg = is_array($segments) ? trim((string) end($segments)) : $rawTrim;
            $checkList = array_unique(array_filter([$rawTrim, $lastSeg]));

            foreach ($checkList as $candidate) {
                $key = $this->normalizeParamKey($candidate);

                if ($isWeatherContext && in_array($key, ['soil_temperature', 'temp', 'ta'], true)) {
                    $key = 'air_temperature';
                }

                if (in_array($key, $this->allowedParameters, true)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * Normalisasi teks kategori.
     */
    protected function normalizeCondition(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/\s+/', ' ', $value);

        return trim($value, " \t\n\r\0\x0B.");
    }

    /**
     * Normalisasi nama tanaman.
     * Menghapus keterangan latin dalam tanda kurung agar nama tanaman
     * pada Knowledge Base, Rule Base, dan Reasoning tetap cocok.
     */
    protected function normalizeCrop(string $crop): string
    {
        $crop = preg_replace('/\([^)]*\)/', '', $crop);

        return preg_replace(
            '/[^a-z0-9]/',
            '',
            strtolower(trim($crop))
        );
    }

    /**
     * Memeriksa apakah tanaman pada baris Excel sesuai
     * dengan tanaman pada Data Petani.
     */
    protected function cropMatches(
        $rowCrop,
        ?string $selectedCrop
    ): bool {
        if (
            $rowCrop === null ||
            trim((string) $rowCrop) === ''
        ) {
            return true;
        }

        if (
            $selectedCrop === null ||
            trim($selectedCrop) === ''
        ) {
            return false;
        }

        return $this->normalizeCrop((string) $rowCrop)
            === $this->normalizeCrop($selectedCrop);
    }

    /**
     * Ambil data dari masing-masing sheet.
     */
    public function getKnowledgeBase(): array
    {
        return $this->getNewWorkbookData()['knownladge base'] ?? [];
    }

    public function getRuleBase(): array
    {
        return $this->getNewWorkbookData()['rule base'] ?? [];
    }

    public function getReasoningBase(): array
    {
        return $this->getNewWorkbookData()['reasoning'] ?? [];
    }

    /**
     * Cocokkan angka dengan rentang Excel.
     *
     * Contoh:
     * 0 ≤ M < 10
     * 15 < P ≤ 25
     * T > 35
     * R < 100
     */
    protected function matchNumericRange(
        float $value,
        string $range
    ): bool {
        $range = trim($range);

        if ($range === '') {
            return false;
        }

        $range = str_replace(',', '.', $range);

        $lowerMatched = false;
        $upperMatched = false;
        $hasComparison = false;

        /*
         * Bentuk angka di sebelah kiri operator.
         * Contoh: 0 ≤ M dan 15 < P.
         */
        preg_match_all(
            '/(-?\d+(?:\.\d+)?)\s*(<=|>=|≤|≥|<|>|=)/u',
            $range,
            $leftMatches,
            PREG_SET_ORDER
        );

        foreach ($leftMatches as $match) {
            $hasComparison = true;

            $number = (float) $match[1];
            $operator = $match[2];

            $matched = match ($operator) {
                '<=' , '≤' => $value >= $number,
                '<' => $value > $number,
                '>=' , '≥' => $value <= $number,
                '>' => $value < $number,
                '=' => abs($value - $number) < 0.0001,
                default => false,
            };

            if (!$matched) {
                return false;
            }

            $lowerMatched = true;
        }

        /*
         * Bentuk operator di sebelah kiri angka.
         * Contoh: M < 10, T > 35, R < 100.
         */
        preg_match_all(
            '/(<=|>=|≤|≥|<|>|=)\s*(-?\d+(?:\.\d+)?)/u',
            $range,
            $rightMatches,
            PREG_SET_ORDER
        );

        foreach ($rightMatches as $match) {
            $hasComparison = true;

            $operator = $match[1];
            $number = (float) $match[2];

            $matched = match ($operator) {
                '<=' , '≤' => $value <= $number,
                '<' => $value < $number,
                '>=' , '≥' => $value >= $number,
                '>' => $value > $number,
                '=' => abs($value - $number) < 0.0001,
                default => false,
            };

            if (!$matched) {
                return false;
            }

            $upperMatched = true;
        }

        return $hasComparison &&
            ($lowerMatched || $upperMatched);
    }

    /**
     * Klasifikasi nilai sensor menggunakan Knowledge Base.
     *
     * Rentang Nilai digunakan sebagai sumber batas utama.
     * Ini juga menghindari masalah sel Excel pH yang
     * terbaca sebagai tanggal.
     */
    public function classifyReading(
        string $paramKey,
        float $value,
        ?string $crop = null
    ): ?array {
        $knowledgeBase = $this->getKnowledgeBase();

        foreach ($knowledgeBase as $row) {
            $parameter = (string) $this->getColumnValue(
                $row,
                ['Parameter'],
                ''
            );

            if ($parameter === '') {
                continue;
            }

            if (
                $this->normalizeParamKey($parameter)
                !== $paramKey
            ) {
                continue;
            }

            $rowCrop = $this->getColumnValue(
                $row,
                ['Tanaman']
            );

            if (!$this->cropMatches($rowCrop, $crop)) {
                continue;
            }

            $range = (string) $this->getColumnValue(
                $row,
                ['Rentang Nilai'],
                ''
            );

            if (!$this->matchNumericRange($value, $range)) {
                continue;
            }

            return [
                'param_raw' => $parameter,
                'kondisi' => $this->getColumnValue(
                    $row,
                    ['Kondisi'],
                    'Belum diketahui'
                ),
                'rentang_raw' => $range,
                'pengetahuan' => $this->getColumnValue(
                    $row,
                    ['Knowledge'],
                    ''
                ),
                'rekomendasi_petani' => $this->getColumnValue(
                    $row,
                    ['Rekomendasi Petani'],
                    ''
                ),
            ];
        }

        return null;
    }

    /**
     * Daftar alias parameter untuk membaca IF PROGRAM.
     */
    protected function getProgramParameterAliases(): array
    {
        return [
            'air temperature' => 'air_temperature',
            'air humidity' => 'air_humidity',
            'soil moisture' => 'moisture',
            'soil ph' => 'ph',
            'nitrogen' => 'nitrogen',
            'fosfor' => 'phosphorus',
            'phosphorus' => 'phosphorus',
            'kalium' => 'potassium',
            'potassium' => 'potassium',
            'cumulative rainfall' => 'rainfall',
            'rainfall' => 'rainfall',
            'curah hujan' => 'rainfall',
            'moisture' => 'moisture',
            'ph' => 'ph',

            // Temperature berbeda dari Air Temperature.
            'temperature' => 'soil_temperature',
        ];
    }

    /**
     * Pecah IF PROGRAM yang menggunakan kategori.
     *
     * Contoh:
     * IF nitrogen (n) rendah AND moisture sangat kering
     * AND rainfall sangat rendah
     */
    protected function parseProgramConditions(
        string $program
    ): array {
        $cacheKey = $this->normalizeProgram($program);
        if ($cacheKey !== '' && array_key_exists($cacheKey, $this->parsedProgramCache)) {
            return $this->parsedProgramCache[$cacheKey];
        }

        $program = trim($program);

        $program = preg_replace(
            '/^IF\s+/i',
            '',
            $program
        );

        $parts = preg_split(
            '/\s+AND\s+/i',
            $program
        );

        $aliases = $this->getProgramParameterAliases();

        // Alias terpanjang diperiksa lebih dahulu.
        uksort(
            $aliases,
            fn ($a, $b) => strlen($b) <=> strlen($a)
        );

        $conditions = [];

        foreach ($parts as $part) {
            $part = strtolower(trim($part));

            if ($part === '') {
                continue;
            }

            $found = false;

            foreach ($aliases as $alias => $paramKey) {
                $pattern = '/^' .
                    preg_quote($alias, '/') .
                    '(?:\s*\([a-z]+\))?\s+(.+)$/iu';

                if (preg_match($pattern, $part, $match)) {
                    $conditions[] = [
                        'raw' => trim($part),
                        'param_key' => $paramKey,
                        'condition' => $this->normalizeCondition(
                            $match[1]
                        ),
                    ];

                    $found = true;
                    break;
                }
            }

            /*
             * Jika satu bagian IF tidak dikenali,
             * rule tidak boleh dianggap cocok.
             */
            if (!$found) {
                if ($cacheKey !== '') {
                    $this->parsedProgramCache[$cacheKey] = [];
                }
                return [];
            }
        }

        if ($cacheKey !== '') {
            $this->parsedProgramCache[$cacheKey] = $conditions;
        }

        return $conditions;
    }

    /**
     * Cocokkan satu kondisi IF PROGRAM dengan hasil klasifikasi.
     */
    protected function conditionMatches(
        array $condition,
        array $classifiedConditions
    ): bool {
        $paramKey = $condition['param_key'];

        if (!isset($classifiedConditions[$paramKey])) {
            return false;
        }

        $actualCondition = $this->normalizeCondition(
            (string) $classifiedConditions[$paramKey]
        );

        $requiredCondition = $this->normalizeCondition(
            (string) $condition['condition']
        );

        return $actualCondition === $requiredCondition;
    }

    /**
     * Semua kondisi IF PROGRAM harus cocok.
     * Logika AND digunakan sesuai isi Excel.
     */
    protected function evaluateRuleMatch(
        array $conditions,
        array $classifiedConditions
    ): int {
        if (empty($conditions)) {
            return 0;
        }

        foreach ($conditions as $condition) {
            if (!$this->conditionMatches(
                $condition,
                $classifiedConditions
            )) {
                return 0;
            }
        }

        return count($conditions);
    }

    /**
     * Normalisasi IF PROGRAM agar perbedaan spasi
     * dan huruf besar/kecil tidak mengganggu pencarian.
     */
    protected function normalizeProgram(string $program): string
    {
        $program = strtolower(trim($program));
        $program = preg_replace('/\s+/', ' ', $program);

        return $program;
    }

    /**
     * Bangun index in-memory untuk sheet Reasoning agar pencarian rule sangat cepat.
     */
    protected function getReasoningIndex(array $reasoningRows): array
    {
        if ($this->reasoningIndex !== null) {
            return $this->reasoningIndex;
        }

        $byProgram = [];
        $byIf = [];
        $globalByProgram = [];
        $globalByIf = [];

        foreach ($reasoningRows as $reason) {
            $rawCrop = trim((string) ($this->getColumnValue($reason, ['Tanaman'], '') ?? ''));
            $cropKey = $rawCrop !== '' ? $this->normalizeCrop($rawCrop) : '';

            $reasonProgram = (string) $this->getColumnValue($reason, ['IF (PROGRAM)'], '');
            $normProgram = $reasonProgram !== '' ? $this->normalizeProgram($reasonProgram) : '';

            $reasonIf = (string) $this->getColumnValue($reason, ['IF'], '');
            $normIf = $reasonIf !== '' ? $this->normalizeProgram($reasonIf) : '';

            if ($normProgram !== '') {
                if ($cropKey !== '') {
                    $byProgram[$cropKey][$normProgram] ??= $reason;
                } else {
                    $globalByProgram[$normProgram] ??= $reason;
                }
            }

            if ($normIf !== '') {
                if ($cropKey !== '') {
                    $byIf[$cropKey][$normIf] ??= $reason;
                } else {
                    $globalByIf[$normIf] ??= $reason;
                }
            }
        }

        $this->reasoningIndex = [
            'by_program' => $byProgram,
            'by_if' => $byIf,
            'global_by_program' => $globalByProgram,
            'global_by_if' => $globalByIf,
        ];

        return $this->reasoningIndex;
    }

    /**
     * Cari baris reasoning yang cocok dengan Rule Base.
     */
    protected function findReasoning(
        array $rule,
        array $reasoningRows,
        ?string $crop
    ): ?array {
        $index = $this->getReasoningIndex($reasoningRows);
        $cropKey = ($crop !== null && trim($crop) !== '') ? $this->normalizeCrop($crop) : '';

        $ruleProgram = (string) $this->getColumnValue($rule, ['IF (PROGRAM)'], '');
        $normProgram = $ruleProgram !== '' ? $this->normalizeProgram($ruleProgram) : '';

        $ruleIf = (string) $this->getColumnValue($rule, ['IF'], '');
        $normIf = $ruleIf !== '' ? $this->normalizeProgram($ruleIf) : '';

        if ($normProgram !== '') {
            if ($cropKey !== '' && isset($index['by_program'][$cropKey][$normProgram])) {
                return $index['by_program'][$cropKey][$normProgram];
            }
            if (isset($index['global_by_program'][$normProgram])) {
                return $index['global_by_program'][$normProgram];
            }
        }

        if ($normIf !== '') {
            if ($cropKey !== '' && isset($index['by_if'][$cropKey][$normIf])) {
                return $index['by_if'][$cropKey][$normIf];
            }
            if (isset($index['global_by_if'][$normIf])) {
                return $index['global_by_if'][$normIf];
            }
        }

        return null;
    }

    /**
     * Definisi 8 parameter utama yang dikelompokkan ke Soil & Weather.
     */
    protected function getParameterGroups(): array
    {
        return [
            'soil' => [
                'moisture' => ['label' => 'Moisture', 'unit' => '%'],
                'ph' => ['label' => 'pH Tanah', 'unit' => ''],
                'nitrogen' => ['label' => 'Nitrogen (N)', 'unit' => 'mg/kg'],
                'phosphorus' => ['label' => 'Phosphorus (P)', 'unit' => 'mg/kg'],
                'potassium' => ['label' => 'Potassium (K)', 'unit' => 'mg/kg'],
            ],
            'weather' => [
                'air_humidity' => ['label' => 'Air Humidity', 'unit' => '%'],
                'air_temperature' => ['label' => 'Air Temperature', 'unit' => '°C'],
                'rainfall' => ['label' => 'Rainfall', 'unit' => 'mm'],
            ],
        ];
    }

    /**
     * Susun ringkasan Analisis Parameter dari hasil Knowledge Base.
     */
    protected function buildParameterAnalysis(array $analyzedSensors, array $missingParams = []): string
    {
        if (empty($analyzedSensors)) {
            if (!empty($missingParams)) {
                return 'Belum ada data pembacaan sensor dari MQTT. Parameter belum tersedia: ' . implode(', ', $missingParams) . '.';
            }

            return 'Belum ada data pembacaan sensor dari MQTT.';
        }

        $abnormal = [];
        $normal = [];

        foreach ($analyzedSensors as $sensor) {
            $condition = strtolower(trim((string) ($sensor['condition'] ?? '')));
            $knowledge = trim((string) ($sensor['knowledge'] ?? ''));
            if ($knowledge === '' || str_contains($condition, 'belum terklasifikasi')) {
                continue;
            }

            $isNormal = str_contains($condition, 'normal')
                || str_contains($condition, 'optimal')
                || str_contains($condition, 'netral');

            if ($isNormal) {
                $normal[] = $knowledge;
            } else {
                $abnormal[] = $knowledge;
            }
        }

        $selected = !empty($abnormal) ? array_slice(array_unique($abnormal), 0, 2) : array_slice(array_unique($normal), 0, 2);

        $summary = empty($selected)
            ? 'Parameter sensor sudah terbaca, namun belum memiliki deskripsi klasifikasi di Knowledge Base.'
            : implode(' ', $selected);

        if (!empty($missingParams)) {
            $summary .= ' Parameter belum tersedia: ' . implode(', ', $missingParams) . '.';
        }

        return $summary;
    }

    /**
     * Ambil rekomendasi pupuk, nama/jenis pupuk, dan rekomendasi petani murni dari Excel.
     */
    protected function buildRecommendationsFromExcel(?array $bestMatch, array $analyzedSensors): array
    {
        $fertilizerRec = null;
        $fertilizerType = null;
        $farmerRec = null;

        if ($bestMatch !== null) {
            $reasoningRow = $bestMatch['reasoning'] ?? null;
            $ruleRow = $bestMatch['rule'] ?? [];

            $getField = function (array $aliases) use ($reasoningRow, $ruleRow): ?string {
                if ($reasoningRow !== null) {
                    $val = trim((string) ($this->getColumnValue($reasoningRow, $aliases, '') ?? ''));
                    if ($val !== '') {
                        return $val;
                    }
                }
                $val = trim((string) ($this->getColumnValue($ruleRow, $aliases, '') ?? ''));
                return $val !== '' ? $val : null;
            };

            $fertilizerRec = $getField(['Rekomendasi Pupuk']);
            $fertilizerType = $getField(['Nama/Jenis Pupuk']);
            $farmerRec = $getField(['Rekomendasi Petani']);

            if ($farmerRec !== null) {
                return [
                    'fertilizer_recommendation' => $fertilizerRec,
                    'fertilizer_type' => $fertilizerType,
                    'farmer_recommendation' => $farmerRec,
                ];
            }
        }

        $abnormalRecs = [];
        $normalRecs = [];

        foreach ($analyzedSensors as $sensor) {
            $rec = trim((string) ($sensor['rekomendasi_petani'] ?? ''));
            if ($rec === '') {
                continue;
            }

            $condition = strtolower(trim((string) ($sensor['condition'] ?? '')));
            $isNormal = str_contains($condition, 'normal')
                || str_contains($condition, 'optimal')
                || str_contains($condition, 'netral');

            if ($isNormal) {
                $normalRecs[] = $rec;
            } else {
                $abnormalRecs[] = $rec;
            }
        }

        $selected = !empty($abnormalRecs)
            ? array_slice(array_unique($abnormalRecs), 0, 2)
            : array_slice(array_unique($normalRecs), 0, 1);

        if (!empty($selected)) {
            $farmerRec = implode(' ', $selected);
        } elseif (empty($analyzedSensors)) {
            $farmerRec = 'Belum ada rekomendasi karena data sensor belum tersedia.';
        } else {
            $farmerRec = 'Belum ada rekomendasi aturan karena kombinasi parameter belum memiliki aturan yang sesuai dalam Rule Base.';
        }

        return [
            'fertilizer_recommendation' => $fertilizerRec,
            'fertilizer_type' => $fertilizerType,
            'farmer_recommendation' => $farmerRec,
        ];
    }

    /**
     * Ambil timestamp pembacaan terbaru dalam integer agar bisa dibandingkan secara akurat.
     */
    protected function getReadingTimestamp($reading): int
    {
        if (!$reading || empty($reading->received_at)) {
            return 0;
        }

        try {
            return strtotime((string) $reading->received_at) ?: 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Format label parameter + satuan (mis. "Moisture (%)", "pH Tanah").
     */
    protected function formatParamDisplayName(string $label, string $unit): string
    {
        return $unit !== '' ? "{$label} ({$unit})" : $label;
    }

    /**
     * Evaluasi sekumpulan device menggunakan Knowledge Base, Rule Base, dan Reasoning.
     *
     * Opsi $options (opsional):
     * - soil_devices: koleksi device tanah khusus untuk kartu Soil Sensor
     * - weather_devices: koleksi device cuaca bersama dari Weather Sensor - 99
     * - weather_only: bool jika evaluasi hanya untuk kartu Weather Sensor - 99
     */
    protected function evaluateDeviceSet(iterable $devices, ?string $crop, array $options = []): array
    {
        $sensorValues = [];
        $classifiedConditions = [];
        $analyzedSensors = [];
        $analyzedByParam = [];
        $readingTimestamps = [];

        $weatherOnly = (bool) ($options['weather_only'] ?? false);
        $hasSeparatedSources = array_key_exists('soil_devices', $options) || array_key_exists('weather_devices', $options);

        /*
         * 1. Susun daftar sumber pembacaan MQTT tanpa mencampurkan perangkat tanah dan cuaca.
         */
        $sources = [];
        if ($hasSeparatedSources) {
            foreach (($options['soil_devices'] ?? []) as $d) {
                $sources[] = ['device' => $d, 'role' => 'soil'];
            }
            foreach (($options['weather_devices'] ?? []) as $d) {
                $sources[] = ['device' => $d, 'role' => 'weather'];
            }
        } else {
            foreach ($devices as $d) {
                $role = $weatherOnly ? 'weather' : 'any';
                $sources[] = ['device' => $d, 'role' => $role];
            }
        }

        foreach ($sources as $source) {
            $device = $source['device'];
            $role = $source['role'];
            $reading = $device->latestReading ?? null;

            if (!$reading || $reading->value === null || $reading->value === '' || !is_numeric($reading->value)) {
                continue;
            }

            $isWeatherContext = $role === 'weather' || ($role === 'any' && $this->isWeatherDevice($device));
            $paramKey = $this->resolveDeviceParamKey($device, $isWeatherContext);

            if ($paramKey === null || !in_array($paramKey, $this->allowedParameters, true)) {
                continue;
            }

            // Jaga pemisahan tegas antara 5 parameter tanah dan 3 parameter cuaca
            if ($role === 'soil' && !in_array($paramKey, $this->soilParameterKeys, true)) {
                continue;
            }
            if ($role === 'weather' && !in_array($paramKey, $this->weatherParameterKeys, true)) {
                continue;
            }

            $ts = $this->getReadingTimestamp($reading);
            if (isset($readingTimestamps[$paramKey]) && $ts < $readingTimestamps[$paramKey]) {
                continue;
            }
            $readingTimestamps[$paramKey] = $ts;

            $value = (float) $reading->value;
            $sensorValues[$paramKey] = $value;

            /*
             * 2. Klasifikasi nilai menggunakan Knowledge Base (hanya dari Excel utama).
             */
            $classification = $this->classifyReading(
                $paramKey,
                $value,
                $crop
            );

            $condition = $classification['kondisi'] ?? null;

            if ($condition !== null) {
                $classifiedConditions[$paramKey] =
                    $this->normalizeCondition((string) $condition);
            }

            $entry = [
                'param_key' => $paramKey,
                'name' => $device->name,
                'group' => in_array($paramKey, $this->weatherParameterKeys, true) ? 'weather' : 'soil',
                'value' => $value,
                'unit' => $device->unit ?? '',
                'condition' => $condition ?? 'Belum terklasifikasi',
                'knowledge' => $classification['pengetahuan']
                    ?? 'Nilai sensor belum memiliki klasifikasi yang sesuai di Knowledge Base.',
                'rekomendasi_petani' => $classification['rekomendasi_petani'] ?? '',
                'range' => $classification['rentang_raw'] ?? '-',
                'received_at' => $reading->received_at ?? null,
                'has_classification' => $classification !== null,
            ];

            $analyzedByParam[$paramKey] = $entry;
        }

        // Susun analyzedSensors sesuai urutan baku (5 tanah lalu 3 cuaca)
        $orderedKeys = $weatherOnly
            ? $this->weatherParameterKeys
            : array_merge($this->soilParameterKeys, $this->weatherParameterKeys);

        foreach ($orderedKeys as $paramKey) {
            if (isset($analyzedByParam[$paramKey])) {
                $analyzedSensors[] = $analyzedByParam[$paramKey];
            }
        }

        /*
         * 3. Kelompokkan 8 parameter utama menjadi Soil Sensor & Weather Sensor
         *    sekaligus catat parameter yang belum memiliki data MQTT.
         */
        $groups = $this->getParameterGroups();
        $soilSensors = [];
        $weatherSensors = [];
        $parameterAnalysisItems = [];
        $missingSoilParams = [];
        $missingWeatherParams = [];

        foreach (['soil' => &$soilSensors, 'weather' => &$weatherSensors] as $groupKey => &$target) {
            foreach ($groups[$groupKey] as $paramKey => $meta) {
                $found = $analyzedByParam[$paramKey] ?? null;
                $unit = ($found && trim((string) $found['unit']) !== '')
                    ? trim((string) $found['unit'])
                    : $meta['unit'];
                $displayName = $this->formatParamDisplayName($meta['label'], $unit);

                if ($found === null) {
                    if ($groupKey === 'soil') {
                        $missingSoilParams[] = $displayName;
                    } else {
                        $missingWeatherParams[] = $displayName;
                    }
                }

                $item = [
                    'param_key' => $paramKey,
                    'group' => $groupKey,
                    'label' => $meta['label'],
                    'value' => $found ? $found['value'] : null,
                    'unit' => $unit,
                    'condition' => $found ? $found['condition'] : 'Belum Ada Data',
                    'range' => $found ? $found['range'] : '-',
                    'knowledge' => $found
                        ? $found['knowledge']
                        : 'Data sensor belum tersedia dari MQTT.',
                    'rekomendasi_petani' => $found ? ($found['rekomendasi_petani'] ?? '') : '',
                    'received_at' => $found ? ($found['received_at'] ?? null) : null,
                    'has_reading' => $found !== null,
                ];

                $target[] = $item;
                if (!$weatherOnly || $groupKey === 'weather') {
                    $parameterAnalysisItems[] = $item;
                }
            }
        }
        unset($target);

        $missingParams = $weatherOnly
            ? $missingWeatherParams
            : array_merge($missingSoilParams, $missingWeatherParams);

        /*
         * 4. Baca Rule Base dan Reasoning (skip pencocokan rule jika weather_only).
         */
        $matchedRules = [];
        $bestMatch = null;

        if (!$weatherOnly) {
            $ruleRows = $this->getRuleBase();
            $reasoningRows = $this->getReasoningBase();

            foreach ($ruleRows as $rule) {
                $ruleCrop = $this->getColumnValue(
                    $rule,
                    ['Tanaman']
                );

                if (!$this->cropMatches($ruleCrop, $crop)) {
                    continue;
                }

                $program = (string) $this->getColumnValue(
                    $rule,
                    ['IF (PROGRAM)'],
                    ''
                );

                if (trim($program) === '') {
                    continue;
                }

                $conditions = $this->parseProgramConditions(
                    $program
                );

                if (empty($conditions)) {
                    continue;
                }

                $score = $this->evaluateRuleMatch(
                    $conditions,
                    $classifiedConditions
                );

                /*
                 * Hanya rule yang seluruh kondisi AND-nya
                 * terpenuhi yang boleh menjadi hasil.
                 */
                if ($score !== count($conditions)) {
                    continue;
                }

                $reasoning = $this->findReasoning(
                    $rule,
                    $reasoningRows,
                    $crop
                );

                $matchedRules[] = [
                    'score' => $score,
                    'rule' => $rule,
                    'reasoning' => $reasoning,
                    'conditions' => $conditions,
                ];
            }

            /*
             * Prioritaskan rule dengan kondisi terbanyak.
             */
            usort(
                $matchedRules,
                fn ($a, $b) => $b['score'] <=> $a['score']
            );

            $bestMatch = $matchedRules[0] ?? null;
        }

        /*
         * 5. Susun hasil reasoning murni dari Excel.
         */
        $reasoningText = null;
        $ifMatched = null;
        $matchedConditions = [];
        $landCondition = null;

        if ($bestMatch !== null) {
            $reasoningRow = $bestMatch['reasoning'];
            $ruleRow = $bestMatch['rule'];

            if ($reasoningRow !== null) {
                $reasoningText = $this->getColumnValue(
                    $reasoningRow,
                    ['Reasoning'],
                    null
                );

                $landCondition = $this->getColumnValue(
                    $reasoningRow,
                    ['THEN (Kondisi Lahan)'],
                    null
                );
            }

            if (!$reasoningText) {
                $reasoningText = $this->getColumnValue(
                    $ruleRow,
                    ['THEN (Kondisi Lahan)'],
                    'Reasoning belum tersedia.'
                );
            }

            if (!$landCondition) {
                $landCondition = $this->getColumnValue(
                    $ruleRow,
                    ['THEN (Kondisi Lahan)'],
                    null
                );
            }

            $ifMatched = $this->getColumnValue(
                $ruleRow,
                ['IF (PROGRAM)'],
                ''
            );

            $matchedConditions = $bestMatch['conditions'];
        }

        $recommendations = $this->buildRecommendationsFromExcel($bestMatch, $analyzedSensors);
        $parameterAnalysis = $this->buildParameterAnalysis($analyzedSensors, $missingParams);

        if (empty($analyzedSensors)) {
            $defaultReasoningFallback = 'Belum ada data pembacaan sensor dari MQTT.';
        } else {
            $defaultReasoningFallback = 'Kombinasi parameter saat ini belum memiliki aturan yang sesuai dalam Rule Base.';
        }

        $reasoningResult = [
            'title' => 'Engineering Knowledge',
            'reasoning' => $reasoningText ?? $defaultReasoningFallback,
            'if_matched' => $ifMatched,
            'conditions' => $matchedConditions,
            'land_condition' => $landCondition,
            'fertilizer_recommendation' => $recommendations['fertilizer_recommendation'],
            'fertilizer_type' => $recommendations['fertilizer_type'],
            'farmer_recommendation' => $recommendations['farmer_recommendation'],
            'parameter_analysis' => $parameterAnalysis,
            'missing_params' => $missingParams,
            'missing_soil_params' => $missingSoilParams,
            'missing_weather_params' => $missingWeatherParams,
            'is_custom' => $bestMatch !== null,
        ];

        return [
            'engineering_reasoning' => $reasoningResult,
            'analyzed_sensors' => $analyzedSensors,
            'matched_rules' => $matchedRules,
            'sensor_values' => $sensorValues,
            'classified_conditions' => $classifiedConditions,
            'soil_sensors' => $soilSensors,
            'weather_sensors' => $weatherSensors,
            'parameter_analysis' => $parameterAnalysis,
            'parameter_analysis_items' => $parameterAnalysisItems,
            'fertilizer_recommendation' => $recommendations['fertilizer_recommendation'],
            'fertilizer_type' => $recommendations['fertilizer_type'],
            'farmer_recommendation' => $recommendations['farmer_recommendation'],
            'land_condition' => $landCondition,
            'if_matched' => $ifMatched,
            'missing_params' => $missingParams,
            'missing_soil_params' => $missingSoilParams,
            'missing_weather_params' => $missingWeatherParams,
        ];
    }

    /**
     * Cocokkan node atau device ke kategori Weather Sensor (termasuk label lama Non-Portable/Sensor Cuaca).
     */
    protected function matchesWeatherText(string $text): bool
    {
        return (bool) preg_match('/weather|cuaca|non[\s\-_]*portab(?:le|el)|stasiun|fixed|tetap/i', $text);
    }

    protected function matchesNonPortableText(string $text): bool
    {
        return $this->matchesWeatherText($text);
    }

    protected function isNonPortableNodeName(string $name): bool
    {
        return $this->matchesWeatherText($name);
    }

    protected function isWeatherNode($node): bool
    {
        $fields = [
            (string) ($node->name ?? ''),
            (string) ($node->area?->name ?? ''),
            (string) ($node->mqtt_topic ?? ''),
            (string) ($node->filter_key ?? ''),
            (string) ($node->filter_value ?? ''),
        ];

        foreach ($fields as $field) {
            if ($field !== '' && $this->matchesWeatherText($field)) {
                return true;
            }
        }

        return false;
    }

    protected function isNonPortableNode($node): bool
    {
        return $this->isWeatherNode($node);
    }

    protected function isWeatherDevice($device): bool
    {
        $fields = [
            (string) ($device->name ?? ''),
            (string) ($device->notes ?? ''),
            (string) ($device->value_path ?? ''),
        ];

        foreach ($fields as $field) {
            if ($field !== '' && $this->matchesWeatherText($field)) {
                return true;
            }
        }

        return false;
    }

    protected function isNonPortableDevice($device): bool
    {
        return $this->isWeatherDevice($device);
    }

    /**
     * Bedakan node Weather Sensor - 99 (lama) dari Weather Sensor baru.
     */
    protected function isWeather99Node($node): bool
    {
        if (!$this->isWeatherNode($node)) {
            return false;
        }

        $name = (string) ($node->name ?? '');
        $topic = (string) ($node->mqtt_topic ?? '');

        return (bool) preg_match('/(?:^|[^0-9])99(?:$|[^0-9])/', $name . ' ' . $topic);
    }

    /**
     * Petakan node ke slot Soil Sensor 1, 2, atau 3 tanpa mengubah nama/ID di database.
     * Mendukung pola nama "Soil Sensor - 1", "Portable Sensor 1", topik "lora-swarm/soil/1", dan Blok A/B/C.
     */
    protected function matchPortableSlot(string $nodeName, string $areaName, string $mqttTopic = ''): ?int
    {
        if (
            $this->matchesWeatherText($nodeName) ||
            $this->matchesWeatherText($areaName) ||
            $this->matchesWeatherText($mqttTopic)
        ) {
            return null;
        }

        foreach ([1, 2, 3] as $slot) {
            if ($mqttTopic !== '' && preg_match('/\bsoil\s*[\/\-_]\s*' . $slot . '\b/i', $mqttTopic)) {
                return $slot;
            }
        }

        foreach ([1, 2, 3] as $slot) {
            if (preg_match('/soil\s*sensor\s*[\-–_]*\s*' . $slot . '\b/i', $nodeName)) {
                return $slot;
            }
        }

        foreach ([1, 2, 3] as $slot) {
            if (preg_match('/portable.*\b' . $slot . '\b/i', $nodeName)) {
                return $slot;
            }
        }

        foreach ([1, 2, 3] as $slot) {
            if (preg_match('/sensor\s*[\-–_]*\s*' . $slot . '\b/i', $nodeName)) {
                return $slot;
            }
        }

        $areaMap = [1 => 'a', 2 => 'b', 3 => 'c'];
        foreach ($areaMap as $slot => $letter) {
            if (preg_match('/\bblok\s*' . $letter . '\b/i', $areaName)) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * Bangun satu struktur kartu Weather Sensor dari kumpulan node & device tertentu.
     */
    protected function buildWeatherCardData(
        string $displayName,
        array $weatherNodes,
        Collection $weatherDevices,
        ?string $crop
    ): array {
        $hasWeatherInDb = !empty($weatherNodes) || $weatherDevices->isNotEmpty();

        $weatherEval = $this->evaluateDeviceSet(
            $weatherDevices,
            $crop,
            ['weather_devices' => $weatherDevices, 'weather_only' => true]
        );

        $hasReadings = !empty($weatherEval['analyzed_sensors']);
        $weatherIsActive = collect($weatherNodes)->contains(fn ($n) => (bool) $n->is_active)
            || $weatherDevices->contains(fn ($d) => (bool) $d->is_active);

        $weatherAreas = collect($weatherNodes)
            ->map(fn ($n) => trim((string) ($n->area?->name ?? '')))
            ->filter()
            ->unique()
            ->values();

        $weatherLocationLabel = $weatherAreas->isNotEmpty() ? $weatherAreas->implode(', ') : '';
        $weatherLatestAt = collect($weatherEval['weather_sensors'])
            ->pluck('received_at')
            ->filter()
            ->sortDesc()
            ->first();

        return [
            'has_node' => $hasWeatherInDb,
            'has_readings' => $hasReadings,
            'is_waiting' => !$hasReadings,
            'node_ids' => collect($weatherNodes)->pluck('id')->all(),
            'device_ids' => $weatherDevices->pluck('id')->filter()->values()->all(),
            'original_names' => collect($weatherNodes)->pluck('name')->values()->all(),
            'mqtt_topics' => collect($weatherNodes)->pluck('mqtt_topic')->filter()->values()->all(),
            'name' => $displayName,
            'station_label' => 'Stasiun Tetap',
            'block' => $weatherLocationLabel !== '' ? $weatherLocationLabel : 'Stasiun Tetap',
            'location_label' => $weatherLocationLabel,
            'is_active' => $weatherIsActive,
            'status_label' => $hasReadings
                ? ($weatherIsActive ? 'Aktif' : 'Nonaktif')
                : 'Waiting',
            'weather_sensors' => $weatherEval['weather_sensors'],
            'parameter_analysis' => $hasReadings
                ? $weatherEval['parameter_analysis']
                : ($hasWeatherInDb
                    ? "{$displayName} terdaftar, namun belum ada data pembacaan cuaca terbaru dari MQTT."
                    : "Perangkat {$displayName} belum terdaftar di database."),
            'parameter_analysis_items' => $weatherEval['parameter_analysis_items'],
            'missing_params' => $weatherEval['missing_weather_params'],
            'latest_reading_at' => $weatherLatestAt,
            'areas' => $weatherAreas->all(),
        ];
    }

    /**
     * Bangun satu struktur kartu Soil Sensor yang terintegrasi dengan Weather Sensor pasangannya.
     */
    protected function buildSoilCardData(
        ?int $slot,
        string $displayName,
        $node,
        Collection $soilDevices,
        Collection $weatherDevices,
        ?string $crop
    ): array {
        $eval = $this->evaluateDeviceSet(
            collect(),
            $crop,
            [
                'soil_devices' => $soilDevices,
                'weather_devices' => $weatherDevices,
            ]
        );

        $hasSoilReadings = count($eval['missing_soil_params']) < count($this->soilParameterKeys);
        $hasWeatherReadings = count($eval['missing_weather_params']) < count($this->weatherParameterKeys);

        if ($node !== null) {
            $block = trim((string) ($node->area?->name ?? ''));
            $soilLatestAt = collect($eval['soil_sensors'])
                ->pluck('received_at')
                ->filter()
                ->sortDesc()
                ->first();

            return [
                'slot' => $slot,
                'has_node' => true,
                'has_readings' => $hasSoilReadings,
                'is_waiting' => !$hasSoilReadings,
                'node_id' => $node->id,
                'device_ids' => $soilDevices->pluck('id')->filter()->values()->all(),
                'original_name' => $node->name,
                'mqtt_topic' => $node->mqtt_topic ?? null,
                'name' => $displayName,
                'block' => $block !== '' ? $block : 'Blok belum diatur',
                'is_active' => (bool) $node->is_active,
                'status_label' => $hasSoilReadings
                    ? ($node->is_active ? 'Aktif' : 'Nonaktif')
                    : 'Waiting',
                'soil_sensors' => $eval['soil_sensors'],
                'weather_sensors' => $eval['weather_sensors'],
                'parameter_analysis' => $eval['parameter_analysis'],
                'parameter_analysis_items' => $eval['parameter_analysis_items'],
                'reasoning' => $eval['engineering_reasoning']['reasoning'],
                'land_condition' => $eval['engineering_reasoning']['land_condition'],
                'if_matched' => $eval['engineering_reasoning']['if_matched'],
                'reasoning_matched' => $eval['engineering_reasoning']['is_custom'],
                'fertilizer_recommendation' => $eval['engineering_reasoning']['fertilizer_recommendation'],
                'fertilizer_type' => $eval['engineering_reasoning']['fertilizer_type'],
                'farmer_recommendation' => $eval['engineering_reasoning']['farmer_recommendation'],
                'missing_params' => $eval['missing_params'],
                'missing_soil_params' => $eval['missing_soil_params'],
                'missing_weather_params' => $eval['missing_weather_params'],
                'has_soil_readings' => $hasSoilReadings,
                'has_weather_readings' => $hasWeatherReadings,
                'latest_reading_at' => $soilLatestAt,
            ];
        }

        return [
            'slot' => $slot,
            'has_node' => false,
            'has_readings' => false,
            'is_waiting' => true,
            'node_id' => null,
            'device_ids' => [],
            'original_name' => null,
            'mqtt_topic' => null,
            'name' => $displayName,
            'block' => '-',
            'is_active' => false,
            'status_label' => 'Waiting',
            'soil_sensors' => $eval['soil_sensors'],
            'weather_sensors' => $eval['weather_sensors'],
            'parameter_analysis' => $eval['parameter_analysis'],
            'parameter_analysis_items' => $eval['parameter_analysis_items'],
            'reasoning' => 'Belum ada data pembacaan sensor dari MQTT.',
            'land_condition' => null,
            'if_matched' => null,
            'reasoning_matched' => false,
            'fertilizer_recommendation' => null,
            'fertilizer_type' => null,
            'farmer_recommendation' => 'Belum ada rekomendasi karena perangkat belum memiliki data sensor.',
            'missing_params' => $eval['missing_params'],
            'missing_soil_params' => $eval['missing_soil_params'],
            'missing_weather_params' => $eval['missing_weather_params'],
            'has_soil_readings' => false,
            'has_weather_readings' => $hasWeatherReadings,
            'latest_reading_at' => null,
        ];
    }

    /**
     * Bangun data kartu:
     * - Soil Sensor - 1, 2, 3 berpasangan dengan Weather Sensor - 99
     * - Soil Sensor (baru) berpasangan dengan Weather Sensor (baru), terpisah total dari 1/2/3 dan 99
     */
    protected function buildNodeCards(Collection $devices, ?string $crop): array
    {
        $devicesByNode = $devices->groupBy(fn ($d) => $d->node_id ?? 0);

        $nodes = collect();
        try {
            $nodes = Node::with('area')->orderBy('name')->get();
        } catch (\Throwable $e) {
            $nodes = collect();
        }

        // Sertakan node dari relasi $devices bila belum ada di $nodes
        foreach ($devices as $device) {
            if ($device->node && !$nodes->contains('id', $device->node->id)) {
                $nodes->push($device->node);
            }
        }

        $soilSlots = [1 => null, 2 => null, 3 => null];
        $soilSlotNodeIds = [];
        $secondarySoilNodes = [];
        $secondarySoilNodeIds = [];
        $weather99Nodes = [];
        $secondaryWeatherNodes = [];

        foreach ($nodes as $node) {
            $nodeName = (string) ($node->name ?? '');
            $areaName = (string) ($node->area?->name ?? '');
            $mqttTopic = (string) ($node->mqtt_topic ?? '');

            if ($this->isWeatherNode($node)) {
                if ($this->isWeather99Node($node)) {
                    $weather99Nodes[] = $node;
                } else {
                    $secondaryWeatherNodes[] = $node;
                }
                continue;
            }

            $slot = $this->matchPortableSlot($nodeName, $areaName, $mqttTopic);
            if ($slot !== null && $soilSlots[$slot] === null) {
                $soilSlots[$slot] = $node;
                $soilSlotNodeIds[] = $node->id;
            } else {
                $secondarySoilNodes[] = $node;
                $secondarySoilNodeIds[] = $node->id;
            }
        }

        $allSoilNodeIds = array_merge($soilSlotNodeIds, $secondarySoilNodeIds);
        $weather99NodeIds = collect($weather99Nodes)->pluck('id')->all();
        $secondaryWeatherNodeIds = collect($secondaryWeatherNodes)->pluck('id')->all();

        // Weather Sensor - 99 devices (hanya milik node 99).
        $weather99Devices = $devices->filter(function ($device) use ($allSoilNodeIds, $weather99NodeIds, $secondaryWeatherNodeIds) {
            if ($device->node_id !== null && in_array($device->node_id, $allSoilNodeIds, true)) {
                return false;
            }
            if ($device->node_id !== null && in_array($device->node_id, $secondaryWeatherNodeIds, true)) {
                return false;
            }
            if ($device->node_id !== null && in_array($device->node_id, $weather99NodeIds, true)) {
                return true;
            }
            return false;
        })->values();

        // Weather Sensor (baru) devices (terpisah total dari Weather Sensor - 99).
        $secondaryWeatherDevices = $devices->filter(function ($device) use ($allSoilNodeIds, $weather99NodeIds, $secondaryWeatherNodeIds) {
            if ($device->node_id !== null && in_array($device->node_id, $allSoilNodeIds, true)) {
                return false;
            }
            if ($device->node_id !== null && in_array($device->node_id, $weather99NodeIds, true)) {
                return false;
            }
            if ($device->node_id !== null && in_array($device->node_id, $secondaryWeatherNodeIds, true)) {
                return true;
            }
            return $this->isWeatherDevice($device);
        })->values();

        $summaryBlocks = [];

        // 1. Kartu Weather Sensor - 99 (pasangan untuk Soil Sensor - 1, 2, 3)
        $weatherCard = $this->buildWeatherCardData(
            'Weather Sensor - 99',
            $weather99Nodes,
            $weather99Devices,
            $crop
        );
        foreach ($weatherCard['areas'] as $areaLabel) {
            $summaryBlocks[] = $areaLabel;
        }
        unset($weatherCard['areas']);

        // 2. Kartu Soil Sensor - 1, 2, 3 (masing-masing berpasangan dengan Weather Sensor - 99)
        $portableCards = [];
        foreach ([1, 2, 3] as $slot) {
            $node = $soilSlots[$slot];
            $soilDevices = $node !== null ? $devicesByNode->get($node->id, collect()) : collect();
            $card = $this->buildSoilCardData(
                $slot,
                "Soil Sensor - {$slot}",
                $node,
                $soilDevices,
                $weather99Devices,
                $crop
            );
            if ($node !== null && !empty($card['block']) && $card['block'] !== 'Blok belum diatur') {
                $summaryBlocks[] = $card['block'];
            }
            $portableCards[] = $card;
        }

        // 3. Kartu Weather Sensor (baru) — terpisah dari Weather Sensor - 99
        $secondaryWeatherCard = $this->buildWeatherCardData(
            'Weather Sensor',
            $secondaryWeatherNodes,
            $secondaryWeatherDevices,
            $crop
        );
        foreach ($secondaryWeatherCard['areas'] as $areaLabel) {
            $summaryBlocks[] = $areaLabel;
        }
        unset($secondaryWeatherCard['areas']);

        // 4. Kartu Soil Sensor (baru) — berpasangan HANYA dengan Weather Sensor (baru)
        $primarySecondarySoilNode = $secondarySoilNodes[0] ?? null;
        $primarySecondarySoilDevices = $primarySecondarySoilNode !== null
            ? $devicesByNode->get($primarySecondarySoilNode->id, collect())
            : collect();

        $secondarySoilCard = $this->buildSoilCardData(
            null,
            'Soil Sensor',
            $primarySecondarySoilNode,
            $primarySecondarySoilDevices,
            $secondaryWeatherDevices,
            $crop
        );
        if (
            $primarySecondarySoilNode !== null &&
            !empty($secondarySoilCard['block']) &&
            $secondarySoilCard['block'] !== 'Blok belum diatur'
        ) {
            $summaryBlocks[] = $secondarySoilCard['block'];
        }

        $monitoredDeviceIds = array_values(array_unique(array_merge(
            $weatherCard['device_ids'],
            $secondaryWeatherCard['device_ids'],
            $secondarySoilCard['device_ids'],
            ...array_map(fn ($c) => $c['device_ids'], $portableCards)
        )));

        return [
            'portable_cards' => $portableCards,
            'soil_cards' => $portableCards,
            'weather_card' => $weatherCard,
            'secondary_soil_card' => $secondarySoilCard,
            'secondary_weather_card' => $secondaryWeatherCard,
            'monitored_device_ids' => $monitoredDeviceIds,
            'non_portable_cards' => [$weatherCard],
            'non_portable_card' => $weatherCard,
            'summary_blocks' => array_values(array_unique($summaryBlocks)),
        ];
    }

    /**
     * Evaluasi seluruh sensor dan Rule Base.
     */
    public function evaluateNodeSensors($devices): array
    {
        $farmerData = FarmerData::latest('id')->first();

        $crop = $farmerData
            ? (string) $farmerData->jenis_tanaman
            : null;

        $deviceCollection = $devices instanceof Collection
            ? $devices
            : collect($devices);

        $overall = $this->evaluateDeviceSet($deviceCollection, $crop);
        $nodeCards = $this->buildNodeCards($deviceCollection, $crop);

        return [
            'engineering_reasoning' => $overall['engineering_reasoning'],
            'analyzed_sensors' => $overall['analyzed_sensors'],
            'farmer_data' => $farmerData,
            'matched_rules' => $overall['matched_rules'],
            'sensor_values' => $overall['sensor_values'],
            'classified_conditions' => $overall['classified_conditions'],
            'portable_cards' => $nodeCards['portable_cards'],
            'soil_cards' => $nodeCards['soil_cards'],
            'weather_card' => $nodeCards['weather_card'],
            'secondary_soil_card' => $nodeCards['secondary_soil_card'],
            'secondary_weather_card' => $nodeCards['secondary_weather_card'],
            'monitored_device_ids' => $nodeCards['monitored_device_ids'],
            'non_portable_cards' => $nodeCards['non_portable_cards'],
            'non_portable_card' => $nodeCards['non_portable_card'],
            'summary_blocks' => $nodeCards['summary_blocks'],
        ];
    }
}
