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
        Cache::forget('ek_new_workbook');
        Cache::forget($this->getWorkbookCacheKey());
    }

    /**
     * Normalisasi nama kolom Excel.
     * Contoh: "Reasoning " menjadi "reasoning".
     */
    protected function normalizeHeader(string $header): string
    {
        return strtolower(
            preg_replace('/[^a-z0-9]/', '', trim($header))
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
     * Membaca tiga sheet workbook Engineering Knowledge.
     */
    public function getNewWorkbookData(): array
    {
        if ($this->workbookDataCache !== null) {
            return $this->workbookDataCache;
        }

        if (!file_exists($this->workbookPath) || (int) @filesize($this->workbookPath) <= 0) {
            throw new \RuntimeException(
                'File engineering knownladge.xlsx tidak ditemukan atau kosong di storage/app/knowledge.'
            );
        }

        $this->workbookDataCache = Cache::remember(
            $this->getWorkbookCacheKey(),
            86400 * 7,
            function () {
                $sheetNames = [
                    'knownladge base',
                    'rule base',
                    'reasoning',
                ];

                $reader = IOFactory::createReaderForFile($this->workbookPath);
                if (method_exists($reader, 'setLoadSheetsOnly')) {
                    $reader->setLoadSheetsOnly($sheetNames);
                }
                if (method_exists($reader, 'setReadFilter')) {
                    $reader->setReadFilter(new class implements IReadFilter {
                        public function readCell($columnAddress, $row, $worksheetName = ''): bool
                        {
                            return Coordinate::columnIndexFromString($columnAddress) <= 15;
                        }
                    });
                }

                $spreadsheet = $reader->load($this->workbookPath);

                $result = [];

                foreach ($sheetNames as $sheetName) {
                    $sheet = $spreadsheet->getSheetByName($sheetName);

                    if (!$sheet) {
                        $spreadsheet->disconnectWorksheets();
                        unset($spreadsheet);
                        throw new \RuntimeException(
                            "Sheet '{$sheetName}' tidak ditemukan."
                        );
                    }

                    $rows = $sheet->toArray(
                        null,
                        true,
                        true,
                        false
                    );

                    if (empty($rows)) {
                        $result[$sheetName] = [];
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

                    $result[$sheetName] = $data;
                }

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                return $result;
            }
        );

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
            str_contains($name, 'humidity') ||
            $name === 'rh'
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
            str_contains($name, 'curah hujan')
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
     */
    protected function normalizeCrop(string $crop): string
    {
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
                return [];
            }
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
     * Cari baris reasoning yang cocok dengan Rule Base.
     */
    protected function findReasoning(
        array $rule,
        array $reasoningRows,
        ?string $crop
    ): ?array {
        $ruleProgram = (string) $this->getColumnValue(
            $rule,
            ['IF (PROGRAM)'],
            ''
        );

        $ruleIf = (string) $this->getColumnValue(
            $rule,
            ['IF'],
            ''
        );

        foreach ($reasoningRows as $reason) {
            $reasonCrop = $this->getColumnValue(
                $reason,
                ['Tanaman']
            );

            if (!$this->cropMatches($reasonCrop, $crop)) {
                continue;
            }

            $reasonProgram = (string) $this->getColumnValue(
                $reason,
                ['IF (PROGRAM)'],
                ''
            );

            $reasonIf = (string) $this->getColumnValue(
                $reason,
                ['IF'],
                ''
            );

            if (
                $ruleProgram !== '' &&
                $reasonProgram !== '' &&
                $this->normalizeProgram($ruleProgram)
                    === $this->normalizeProgram($reasonProgram)
            ) {
                return $reason;
            }

            if (
                $ruleIf !== '' &&
                $reasonIf !== '' &&
                $this->normalizeProgram($ruleIf)
                    === $this->normalizeProgram($reasonIf)
            ) {
                return $reason;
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
                'ph' => ['label' => 'pH Tanah', 'unit' => 'pH'],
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
    protected function buildParameterAnalysis(array $analyzedSensors): string
    {
        if (empty($analyzedSensors)) {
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

        if (empty($selected)) {
            return 'Parameter sensor sudah terbaca, namun belum memiliki deskripsi klasifikasi di Knowledge Base.';
        }

        return implode(' ', $selected);
    }

    /**
     * Susun ringkasan Rekomendasi Petani dari Reasoning/Rule/Knowledge Base.
     */
    protected function buildFarmerRecommendation(?array $bestMatch, array $analyzedSensors): string
    {
        if ($bestMatch !== null) {
            $reasoningRow = $bestMatch['reasoning'] ?? null;
            $ruleRow = $bestMatch['rule'] ?? [];

            $fromReasoning = $reasoningRow !== null
                ? trim((string) $this->getColumnValue($reasoningRow, ['Rekomendasi Petani'], ''))
                : '';

            if ($fromReasoning !== '') {
                return $fromReasoning;
            }

            $fromRule = trim((string) $this->getColumnValue($ruleRow, ['Rekomendasi Petani'], ''));
            if ($fromRule !== '') {
                return $fromRule;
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
            return implode(' ', $selected);
        }

        return empty($analyzedSensors)
            ? 'Belum ada rekomendasi karena data sensor belum tersedia.'
            : 'Pantau kondisi parameter secara berkala sesuai kebutuhan tanaman.';
    }

    /**
     * Evaluasi sekumpulan device menggunakan Knowledge Base, Rule Base, dan Reasoning.
     */
    protected function evaluateDeviceSet(iterable $devices, ?string $crop): array
    {
        $sensorValues = [];
        $classifiedConditions = [];
        $analyzedSensors = [];
        $analyzedByParam = [];

        /*
         * 1. Baca sensor dari latestReading.
         * Tidak membuat koneksi MQTT baru.
         */
        foreach ($devices as $device) {
            $reading = $device->latestReading;

            if (!$reading || $reading->value === null) {
                continue;
            }

            $paramKey = $this->normalizeParamKey(
                (string) $device->name
            );

            if (!in_array(
                $paramKey,
                $this->allowedParameters,
                true
            )) {
                continue;
            }

            $value = (float) $reading->value;

            $sensorValues[$paramKey] = $value;

            /*
             * 2. Klasifikasi nilai menggunakan Knowledge Base.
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
                'value' => $value,
                'unit' => $device->unit ?? '',
                'condition' => $condition ?? 'Belum terklasifikasi',
                'knowledge' => $classification['pengetahuan']
                    ?? 'Nilai sensor belum memiliki klasifikasi yang sesuai di Knowledge Base.',
                'rekomendasi_petani' => $classification['rekomendasi_petani'] ?? '',
                'range' => $classification['rentang_raw'] ?? '-',
            ];

            $analyzedSensors[] = $entry;
            $analyzedByParam[$paramKey] = $entry;
        }

        /*
         * 3. Baca Rule Base dan Reasoning.
         */
        $ruleRows = $this->getRuleBase();
        $reasoningRows = $this->getReasoningBase();

        $matchedRules = [];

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
         * 4. Prioritaskan rule dengan kondisi terbanyak.
         */
        usort(
            $matchedRules,
            fn ($a, $b) => $b['score'] <=> $a['score']
        );

        $bestMatch = $matchedRules[0] ?? null;

        /*
         * 5. Susun hasil reasoning.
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

        $farmerRecommendation = $this->buildFarmerRecommendation($bestMatch, $analyzedSensors);
        $parameterAnalysis = $this->buildParameterAnalysis($analyzedSensors);

        $defaultReasoningFallback = empty($analyzedSensors)
            ? 'Belum ada data pembacaan sensor dari MQTT.'
            : 'Belum ditemukan rule yang seluruh kondisinya sesuai dengan data sensor.';

        $reasoningResult = [
            'title' => 'Engineering Knowledge',
            'reasoning' => $reasoningText ?? $defaultReasoningFallback,
            'if_matched' => $ifMatched,
            'conditions' => $matchedConditions,
            'land_condition' => $landCondition,
            'farmer_recommendation' => $farmerRecommendation,
            'parameter_analysis' => $parameterAnalysis,
            'is_custom' => $bestMatch !== null,
        ];

        /*
         * 6. Kelompokkan 8 parameter utama menjadi Soil Sensor & Weather Sensor.
         */
        $groups = $this->getParameterGroups();
        $soilSensors = [];
        $weatherSensors = [];

        foreach (['soil' => &$soilSensors, 'weather' => &$weatherSensors] as $groupKey => &$target) {
            foreach ($groups[$groupKey] as $paramKey => $meta) {
                $found = $analyzedByParam[$paramKey] ?? null;
                $target[] = [
                    'param_key' => $paramKey,
                    'label' => $meta['label'],
                    'value' => $found ? $found['value'] : null,
                    'unit' => ($found && trim((string) $found['unit']) !== '')
                        ? $found['unit']
                        : $meta['unit'],
                    'condition' => $found ? $found['condition'] : 'Belum Ada Data',
                    'range' => $found ? $found['range'] : '-',
                    'has_reading' => $found !== null,
                ];
            }
        }
        unset($target);

        return [
            'engineering_reasoning' => $reasoningResult,
            'analyzed_sensors' => $analyzedSensors,
            'matched_rules' => $matchedRules,
            'sensor_values' => $sensorValues,
            'classified_conditions' => $classifiedConditions,
            'soil_sensors' => $soilSensors,
            'weather_sensors' => $weatherSensors,
            'parameter_analysis' => $parameterAnalysis,
            'farmer_recommendation' => $farmerRecommendation,
        ];
    }

    /**
     * Cocokkan node atau device ke kategori Non-Portable / Stasiun Tetap.
     */
    protected function matchesNonPortableText(string $text): bool
    {
        return (bool) preg_match('/non[\s\-_]*portab(?:le|el)|stasiun|fixed|tetap/i', $text);
    }

    protected function isNonPortableNodeName(string $name): bool
    {
        return $this->matchesNonPortableText($name);
    }

    protected function isNonPortableNode($node): bool
    {
        $fields = [
            (string) ($node->name ?? ''),
            (string) ($node->area?->name ?? ''),
            (string) ($node->mqtt_topic ?? ''),
            (string) ($node->filter_key ?? ''),
            (string) ($node->filter_value ?? ''),
        ];

        foreach ($fields as $field) {
            if ($field !== '' && $this->matchesNonPortableText($field)) {
                return true;
            }
        }

        return false;
    }

    protected function isNonPortableDevice($device): bool
    {
        $fields = [
            (string) ($device->name ?? ''),
            (string) ($device->notes ?? ''),
            (string) ($device->value_path ?? ''),
        ];

        foreach ($fields as $field) {
            if ($field !== '' && $this->matchesNonPortableText($field)) {
                return true;
            }
        }

        return false;
    }

    protected function matchPortableSlot(string $nodeName, string $areaName): ?int
    {
        if ($this->isNonPortableNodeName($nodeName) || $this->isNonPortableNodeName($areaName)) {
            return null;
        }

        foreach ([1, 2, 3] as $slot) {
            if (preg_match('/portable.*\b' . $slot . '\b/i', $nodeName)) {
                return $slot;
            }
        }

        foreach ([1, 2, 3] as $slot) {
            if (preg_match('/sensor\s*' . $slot . '\b/i', $nodeName)) {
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
     * Bangun data kartu Portable Sensor 1-3 dan Non-Portable Sensor.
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

        $portableSlots = [1 => null, 2 => null, 3 => null];
        $portableNodeIds = [];
        $nonPortableNodes = [];

        foreach ($nodes as $node) {
            $nodeName = (string) ($node->name ?? '');
            $areaName = (string) ($node->area?->name ?? '');

            if ($this->isNonPortableNode($node)) {
                $nonPortableNodes[] = $node;
                continue;
            }

            $slot = $this->matchPortableSlot($nodeName, $areaName);
            if ($slot !== null && $portableSlots[$slot] === null) {
                $portableSlots[$slot] = $node;
                $portableNodeIds[] = $node->id;
            }
        }

        $portableCards = [];
        $summaryBlocks = [];

        foreach ([1, 2, 3] as $slot) {
            $node = $portableSlots[$slot];
            if ($node !== null) {
                $nodeDevices = $devicesByNode->get($node->id, collect());
                $eval = $this->evaluateDeviceSet($nodeDevices, $crop);
                $block = trim((string) ($node->area?->name ?? ''));
                if ($block !== '') {
                    $summaryBlocks[] = $block;
                }

                $portableCards[] = [
                    'slot' => $slot,
                    'has_node' => true,
                    'name' => $node->name,
                    'block' => $block !== '' ? $block : 'Blok belum diatur',
                    'is_active' => (bool) $node->is_active,
                    'status_label' => $node->is_active ? 'Aktif' : 'Nonaktif',
                    'soil_sensors' => $eval['soil_sensors'],
                    'weather_sensors' => $eval['weather_sensors'],
                    'parameter_analysis' => $eval['parameter_analysis'],
                    'reasoning' => $eval['engineering_reasoning']['reasoning'],
                    'reasoning_matched' => $eval['engineering_reasoning']['is_custom'],
                    'farmer_recommendation' => $eval['farmer_recommendation'],
                ];
            } else {
                $emptyEval = $this->evaluateDeviceSet(collect(), $crop);
                $portableCards[] = [
                    'slot' => $slot,
                    'has_node' => false,
                    'name' => "Portable Sensor {$slot}",
                    'block' => '-',
                    'is_active' => false,
                    'status_label' => 'Belum Terhubung',
                    'soil_sensors' => $emptyEval['soil_sensors'],
                    'weather_sensors' => $emptyEval['weather_sensors'],
                    'parameter_analysis' => 'Perangkat Portable Sensor ' . $slot . ' belum terdaftar atau belum memiliki data MQTT di database.',
                    'reasoning' => 'Belum ada data pembacaan sensor dari MQTT.',
                    'reasoning_matched' => false,
                    'farmer_recommendation' => 'Belum ada rekomendasi karena perangkat belum memiliki data sensor.',
                ];
            }
        }

        // Kumpulkan perangkat Non-Portable secara terpisah (tidak boleh mengambil data Portable Sensor).
        $nonPortableNodeIds = collect($nonPortableNodes)->pluck('id')->all();
        $nonPortableDevices = $devices->filter(function ($device) use ($portableNodeIds, $nonPortableNodeIds) {
            if ($device->node_id !== null && in_array($device->node_id, $portableNodeIds, true)) {
                return false;
            }
            if ($device->node_id !== null && in_array($device->node_id, $nonPortableNodeIds, true)) {
                return true;
            }
            return $this->isNonPortableDevice($device);
        })->values();

        $hasNonPortableInDb = !empty($nonPortableNodes) || $nonPortableDevices->isNotEmpty();

        if ($hasNonPortableInDb) {
            $eval = $this->evaluateDeviceSet($nonPortableDevices, $crop);
            $hasReadings = !empty($eval['analyzed_sensors']);

            $isActive = collect($nonPortableNodes)->contains(fn ($n) => (bool) $n->is_active)
                || $nonPortableDevices->contains(fn ($d) => (bool) $d->is_active);

            $areas = collect($nonPortableNodes)
                ->map(fn ($n) => trim((string) ($n->area?->name ?? '')))
                ->filter()
                ->unique()
                ->values();

            foreach ($areas as $areaLabel) {
                $summaryBlocks[] = $areaLabel;
            }

            $locationLabel = $areas->isNotEmpty() ? $areas->implode(', ') : '';

            $nonPortableCard = [
                'has_node' => true,
                'has_readings' => $hasReadings,
                'name' => 'NON-PORTABLE SENSOR',
                'station_label' => 'Stasiun Tetap',
                'block' => $locationLabel !== '' ? $locationLabel : 'Stasiun Tetap',
                'location_label' => $locationLabel,
                'is_active' => $isActive,
                'status_label' => $isActive ? 'Aktif' : 'Nonaktif',
                'soil_sensors' => $eval['soil_sensors'],
                'weather_sensors' => $eval['weather_sensors'],
                'parameter_analysis' => $hasReadings
                    ? $eval['parameter_analysis']
                    : 'Perangkat Non-Portable Sensor terdaftar, namun belum ada data pembacaan sensor dari MQTT.',
                'reasoning' => $hasReadings
                    ? $eval['engineering_reasoning']['reasoning']
                    : 'Belum ada data pembacaan sensor dari MQTT untuk Non-Portable Sensor.',
                'reasoning_matched' => $eval['engineering_reasoning']['is_custom'],
                'farmer_recommendation' => $hasReadings
                    ? $eval['farmer_recommendation']
                    : 'Belum ada rekomendasi karena perangkat belum memiliki data sensor.',
            ];
        } else {
            $emptyEval = $this->evaluateDeviceSet(collect(), $crop);
            $nonPortableCard = [
                'has_node' => false,
                'has_readings' => false,
                'name' => 'NON-PORTABLE SENSOR',
                'station_label' => 'Stasiun Tetap',
                'block' => 'Stasiun Tetap',
                'location_label' => '',
                'is_active' => false,
                'status_label' => 'Belum Terhubung',
                'soil_sensors' => $emptyEval['soil_sensors'],
                'weather_sensors' => $emptyEval['weather_sensors'],
                'parameter_analysis' => 'Perangkat Non-Portable Sensor belum terdaftar di database.',
                'reasoning' => 'Belum ada data pembacaan sensor dari MQTT untuk Non-Portable Sensor.',
                'reasoning_matched' => false,
                'farmer_recommendation' => 'Belum ada rekomendasi karena perangkat Non-Portable Sensor belum terhubung.',
            ];
        }

        return [
            'portable_cards' => $portableCards,
            'non_portable_cards' => [$nonPortableCard],
            'non_portable_card' => $nonPortableCard,
            'summary_blocks' => array_values(array_unique($summaryBlocks)),
        ];
    }

    /**
     * Evaluasi seluruh sensor dan Rule Base.
     */
    public function evaluateNodeSensors($devices): array
    {
        $farmerData = FarmerData::latest(
            'tanggal_pengisian'
        )->first();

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
            'non_portable_cards' => $nodeCards['non_portable_cards'],
            'non_portable_card' => $nodeCards['non_portable_card'],
            'summary_blocks' => $nodeCards['summary_blocks'],
        ];
    }
}
