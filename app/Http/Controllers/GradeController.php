<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeSubjectMark;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    public function index()
    {
        $grades = Grade::with(['subjects', 'sections', 'academicYears'])->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $sections = Section::orderBy('name')->get();
        $academicYears = AcademicYear::orderBy('name')->get();

        return inertia('Grade/Index', [
            'grades' => $grades,
            'subjects' => $subjects,
            'sections' => $sections,
            'academicYears' => $academicYears,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($request) {
                    $yearIds = $request->input('academic_year_ids', []);
                    if (empty($yearIds)) return;

                    $existing = Grade::where('name', $value)
                        ->whereHas('academicYears', fn ($q) => $q->whereIn('academic_year_id', $yearIds))
                        ->exists();

                    if ($existing) {
                        $fail("A class named '{$value}' already exists for one of the selected academic years.");
                    }
                },
            ],
            'code' => ['nullable', 'string', 'max:255'],

            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['exists:subjects,id'],

            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['exists:sections,id'],

            'academic_year_ids' => ['required', 'array', 'min:1'],
            'academic_year_ids.*' => ['exists:academic_years,id'],
        ]);

        $sectionIds = $data['section_ids'] ?? [];

        if (empty($sectionIds)) {
            $sectionA = Section::firstOrCreate(['name' => 'A']);
            $sectionIds = [$sectionA->id];
        }

        $grade = Grade::create([
            'name' => $data['name'],
            'code' => $data['code'],
        ]);

        DB::transaction(function () use ($data, $sectionIds, $grade) {

            $grade->subjects()->sync(
                $data['subject_ids'] ?? []
            );

            $grade->sections()->sync($sectionIds);

            $grade->academicYears()->sync(
                $data['academic_year_ids']
            );
        });

        // Auto-create GradeSubjectMarks for each subject × academic year
        $subjectIds = $data['subject_ids'] ?? [];
        if ($subjectIds) {
            $this->syncGradeSubjectMarks(
                $grade->id,
                $subjectIds,
                $data['academic_year_ids']
            );
        }

        return back()->with(
            'success',
            'Grade created successfully.'
        );
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($request, $id) {
                    $yearIds = $request->input('academic_year_ids', []);
                    if (empty($yearIds)) return;

                    $existing = Grade::where('name', $value)
                        ->where('id', '!=', $id)
                        ->whereHas('academicYears', fn ($q) => $q->whereIn('academic_year_id', $yearIds))
                        ->exists();

                    if ($existing) {
                        $fail("A class named '{$value}' already exists for one of the selected academic years.");
                    }
                },
            ],
            'code' => ['required', 'string', 'max:255'],

            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['exists:subjects,id'],

            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['exists:sections,id'],

            'academic_year_ids' => ['required', 'array', 'min:1'],
            'academic_year_ids.*' => ['exists:academic_years,id'],
        ]);

        $sectionIds = $data['section_ids'] ?? [];

        if (empty($sectionIds)) {
            $sectionA = Section::firstOrCreate(['name' => 'A']);
            $sectionIds = [$sectionA->id];
        }

        $grade = Grade::findOrFail($id);

        $oldSubjectIds = $grade->subjects()->pluck('subjects.id')->toArray();
        $newSubjectIds = $data['subject_ids'] ?? [];

        DB::transaction(function () use ($data, $sectionIds, $grade, $newSubjectIds) {

            $grade->update([
                'name' => $data['name'],
                'code' => $data['code'],
            ]);

            if (array_key_exists('subject_ids', $data)) {
                $grade->subjects()->sync($newSubjectIds);
            }

            $grade->sections()->sync($sectionIds);

            $grade->academicYears()->sync($data['academic_year_ids']);
        });

        // Create marks for newly attached subjects
        $attached = array_diff($newSubjectIds, $oldSubjectIds);
        if ($attached) {
            $this->syncGradeSubjectMarks(
                $grade->id,
                $attached,
                $data['academic_year_ids']
            );
        }

        // Remove marks for detached subjects
        $detached = array_diff($oldSubjectIds, $newSubjectIds);
        if ($detached) {
            $this->removeGradeSubjectMarks(
                $grade->id,
                $detached,
                $data['academic_year_ids']
            );
        }

        return back()->with(
            'success',
            'Grade updated successfully.'
        );
    }
    public function destroy($id)
    {
        $grade = Grade::findOrFail($id);
        $grade->delete();

        return back()->with('success', 'Grade deleted successfully.');
    }

    /**
     * Auto-create GradeSubjectMarks by copying values from SubjectType template.
     */
    private function syncGradeSubjectMarks(int $gradeId, array $subjectIds, array $academicYearIds): void
    {
        $subjects = Subject::whereIn('id', $subjectIds)
            ->with('subjectType')
            ->get()
            ->keyBy('id');

        foreach ($academicYearIds as $academicYearId) {
            foreach ($subjectIds as $subjectId) {
                $subject = $subjects->get($subjectId);
                if (!$subject) continue;

                $template = $subject->subjectType;

                GradeSubjectMark::updateOrCreate(
                    [
                        'subject_id' => $subjectId,
                        'grade_id' => $gradeId,
                        'academic_year_id' => $academicYearId,
                    ],
                    [
                        'subjects_type_id' => $template?->id,
                        'full_marks_th' => $template?->th_fm ?? 0,
                        'pass_marks_th' => $template?->th_pm ?? 0,
                        'full_marks_pr' => $template?->pr_fm,
                        'pass_marks_pr' => $template?->pr_pm,
                        'credit_hours' => $template?->credit_hours,
                        'consider_pm' => true,
                        'grace_marks' => 0,
                    ]
                );
            }
        }
    }

    /**
     * Remove GradeSubjectMarks when subjects are detached from a grade.
     */
    private function removeGradeSubjectMarks(int $gradeId, array $subjectIds, array $academicYearIds): void
    {
        GradeSubjectMark::where('grade_id', $gradeId)
            ->whereIn('academic_year_id', $academicYearIds)
            ->whereIn('subject_id', $subjectIds)
            ->delete();
    }
}
