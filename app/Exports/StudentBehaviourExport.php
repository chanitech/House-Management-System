<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentBehaviourExport implements FromCollection, WithHeadings
{
    protected $studentId;
    protected $filters;

    public function __construct($studentId, $filters = [])
    {
        $this->studentId = $studentId;
        $this->filters = $filters;
    }

    public function collection()
    {
        $student = User::with('points')->findOrFail($this->studentId);

        $query = $student->points();

        // Quick filters
        if (!empty($this->filters['filter'])) {
            if ($this->filters['filter'] === 'week') {
                $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } elseif ($this->filters['filter'] === 'month') {
                $query->whereMonth('created_at', now()->month)
                      ->whereYear('created_at', now()->year);
            } elseif ($this->filters['filter'] === 'year') {
                $query->whereYear('created_at', now()->year);
            }
        }

        // Date range filter
        if (!empty($this->filters['from']) && !empty($this->filters['to'])) {
            $query->whereBetween('created_at', [$this->filters['from'], $this->filters['to']]);
        }

        return $query->get(['type', 'points', 'reason', 'created_at']);
    }

    public function headings(): array
    {
        return [
            'Type',
            'Points',
            'Reason',
            'Date',
        ];
    }
}
