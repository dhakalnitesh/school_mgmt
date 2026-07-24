<?php

namespace App\Http\Requests\Staff\TeacherSubject;

use App\Models\Subject;
use App\Models\TeacherSubjectAssignment;
use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.id' => ['nullable', 'exists:assign_teacher_subject,id'],
            'assignments.*.subject_id' => ['required', 'exists:subjects,id'],
            'assignments.*.staff_id' => ['nullable', 'exists:staff,id'],
            'assignments.*.shift' => ['nullable', 'string', 'in:Morning,Day,Evening'],
            'assignments.*.start_time' => ['nullable', 'date_format:H:i'],
            'assignments.*.end_time' => ['nullable', 'date_format:H:i'],
            'assignments.*.start_date' => ['nullable', 'string'],
            'assignments.*.end_date' => ['nullable', 'string'],
            'assignments.*.credit_hours' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'assignments.*.periods_per_week' => ['nullable', 'integer', 'min:0', 'max:40'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $assignments = $this->input('assignments', []);
            $academicYearId = $this->input('academic_year_id');
            $gradeId = $this->input('grade_id');
            $sectionId = $this->input('section_id');

            $subjectIdsInBatch = collect($assignments)->pluck('subject_id')->filter()->values()->all();

            if (count($subjectIdsInBatch) !== count(array_unique($subjectIdsInBatch))) {
                $validator->errors()->add('assignments', 'Duplicate subjects are not allowed in one batch.');
                return;
            }

            if (empty($subjectIdsInBatch)) return;

            $incomingIds = collect($assignments)->pluck('id')->filter()->values()->all();

            foreach ($assignments as $index => $assignment) {
                if (empty($assignment['subject_id'])) continue;

                $subjectId = $assignment['subject_id'];
                $startDate = !empty($assignment['start_date']) ? $assignment['start_date'] : null;
                $endDate = !empty($assignment['end_date']) ? $assignment['end_date'] : null;
                $id = $assignment['id'] ?? null;

                $existingQuery = TeacherSubjectAssignment::where('academic_year_id', $academicYearId)
                    ->where('grade_id', $gradeId)
                    ->where('subject_id', $subjectId)
                    ->active();

                if ($sectionId) {
                    $existingQuery->where('section_id', $sectionId);
                } else {
                    $existingQuery->whereNull('section_id');
                }

                if ($id) {
                    $existingQuery->where('id', '!=', $id);
                }

                $existingForSubject = $existingQuery->first();

                if ($existingForSubject) {
                    $subjectName = Subject::find($subjectId)->name ?? 'Subject';

                    if (!$startDate || !$endDate) {
                        $validator->errors()->add(
                            "assignments.$index.subject_id",
                            "\"{$subjectName}\" already has an active teacher. Provide start and end dates to assign another."
                        );
                        continue;
                    }

                    $newStartAd = $this->toAd($startDate);
                    $newEndAd = $this->toAd($endDate);

                    if ($newStartAd && $newEndAd) {
                        $overlapQuery = TeacherSubjectAssignment::where('academic_year_id', $academicYearId)
                            ->where('grade_id', $gradeId)
                            ->where('subject_id', $subjectId)
                            ->active();

                        if ($sectionId) {
                            $overlapQuery->where('section_id', $sectionId);
                        } else {
                            $overlapQuery->whereNull('section_id');
                        }

                        if ($id) {
                            $overlapQuery->where('id', '!=', $id);
                        }

                        $overlapQuery->where(function ($q) use ($newStartAd) {
                            $q->whereNull('end_date')->orWhere('end_date', '>=', $newStartAd);
                        })->where(function ($q) use ($newEndAd) {
                            $q->whereNull('start_date')->orWhere('start_date', '<=', $newEndAd);
                        });

                        if ($overlapQuery->exists()) {
                            $validator->errors()->add(
                                "assignments.$index.subject_id",
                                "\"{$subjectName}\" has an active assignment with overlapping dates."
                            );
                        }
                    }
                }
            }
        });
    }

    private function toAd(?string $bsDate): ?string
    {
        if (!$bsDate) return null;
        try {
            return LaravelNepaliDate::from($bsDate)->toEnglishDate();
        } catch (\Exception $e) {
            return null;
        }
    }
}
