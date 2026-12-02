<?php

namespace App\Libraries\Remunerasi;

use App\Models\HolidayModel;

/**
 * WorkingDayCalculator
 *
 * Kalkulator hari kerja resmi berbasis akhir pekan (Sabtu/Minggu)
 * dan tabel `holidays` (hari libur nasional) untuk menghitung SLA revisi
 * 1 hari kerja serta batas cut-off remunerasi bulanan.
 */
class WorkingDayCalculator
{
    private HolidayModel $holidayModel;

    /** @var array<int, array<string, bool>> */
    private array $holidayCacheByYear = [];

    public function __construct(?HolidayModel $holidayModel = null)
    {
        $this->holidayModel = $holidayModel ?? new HolidayModel();
    }

    /**
     * Memeriksa apakah suatu tanggal merupakan hari kerja (bukan Sabtu, Minggu, atau libur nasional).
     */
    public function isWorkingDay(\DateTimeImmutable $date): bool
    {
        $dayOfWeek = (int) $date->format('N'); // 6 = Sabtu, 7 = Minggu
        if ($dayOfWeek >= 6) {
            return false;
        }

        $year = (int) $date->format('Y');
        $holidays = $this->getHolidayMapForYear($year);

        return !isset($holidays[$date->format('Y-m-d')]);
    }

    /**
     * Menambahkan N hari kerja dari waktu awal dengan mempertahankan jam:menit:detik.
     * Contoh: dikembalikan Jumat 14:30 (+1 hari kerja) -> Senin 14:30 (atau Selasa jika Senin libur nasional).
     */
    public function addWorkingDays(\DateTimeImmutable $startAt, int $workingDays = 1): \DateTimeImmutable
    {
        $daysToAdd = max(1, $workingDays);
        $cursor = $startAt;
        $added = 0;
        $guard = 0;

        while ($added < $daysToAdd && $guard < 60) {
            $cursor = $cursor->modify('+1 day');
            $guard++;
            if ($this->isWorkingDay($cursor)) {
                $added++;
            }
        }

        return $cursor;
    }

    /**
     * Menghitung tanggal & jam batas cut-off remunerasi untuk periode (tahun, bulan).
     *
     * @param int    $cutoffDay  0 = akhir bulan berjalan; 1..15 = tanggal di bulan berikutnya
     * @param string $cutoffTime Format HH:MM (default 23:59)
     */
    public function computePeriodCutoff(int $tahun, int $bulan, int $cutoffDay = 0, string $cutoffTime = '23:59'): \DateTimeImmutable
    {
        $cleanTime = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', trim($cutoffTime))
            ? trim($cutoffTime)
            : '23:59';

        $firstDay = new \DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $tahun, $bulan));

        if ($cutoffDay <= 0) {
            $targetDate = $firstDay->modify('last day of this month')->format('Y-m-d');
        } else {
            $nextMonthFirst = $firstDay->modify('+1 month');
            $maxDayNextMonth = (int) $nextMonthFirst->format('t');
            $clampedDay = min($maxDayNextMonth, max(1, $cutoffDay));
            $targetDate = sprintf('%s-%02d', $nextMonthFirst->format('Y-m'), $clampedDay);
        }

        return new \DateTimeImmutable("{$targetDate} {$cleanTime}:59");
    }

    /**
     * Menghitung batas akhir revisi: MIN(returned_at + N hari kerja, tanggal_cutoff_bulanan).
     */
    public function computeRevisionDeadline(
        \DateTimeImmutable $returnedAt,
        int $workingDays,
        \DateTimeImmutable $periodCutoff
    ): \DateTimeImmutable {
        $slaDeadline = $this->addWorkingDays($returnedAt, $workingDays);

        return $slaDeadline < $periodCutoff ? $slaDeadline : $periodCutoff;
    }

    /**
     * @return array<string, bool>
     */
    private function getHolidayMapForYear(int $year): array
    {
        if (isset($this->holidayCacheByYear[$year])) {
            return $this->holidayCacheByYear[$year];
        }

        $start = sprintf('%04d-01-01', $year);
        $end   = sprintf('%04d-12-31', $year);

        $rows = $this->holidayModel
            ->select('holiday_date')
            ->where('holiday_date >=', $start)
            ->where('holiday_date <=', $end)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            if (!empty($row['holiday_date'])) {
                $map[(string) $row['holiday_date']] = true;
            }
        }

        $this->holidayCacheByYear[$year] = $map;

        return $map;
    }
}
