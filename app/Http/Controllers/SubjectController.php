<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\GradeSubjectMark;
use App\Models\Subject;
use App\Models\SubjectType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SubjectController extends Controller
{
    public function index()
    {
        return Inertia::render('Subject/Index', [
            'subjects' => Subject::with(['subjectType', 'grades.academicYears'])
                ->latest()
                ->paginate(10),

            'grades' => Grade::with('academicYears')->orderBy('name')->get(),

            'subjectTypes' => SubjectType::orderBy('name')->get(),

            'academicYears' => AcademicYear::orderBy('name')->get(),

            'maxSortOrderByGrade' => GradeSubject::selectRaw('grade_id, MAX(sort_order) as max_order')
                ->groupBy('grade_id')
                ->pluck('max_order', 'grade_id'),
        ]);
    }

    public function store(Request $request)
    {
        $codes = collect($request->subjects)
            ->pluck('code')
            ->filter()
            ->values()
            ->all();

        $duplicates = array_diff_assoc($codes, array_unique($codes));
        if (!empty($duplicates)) {
            return back()->withErrors([
                'subjects' => 'Duplicate subject codes found in the batch: ' . implode(', ', array_unique($duplicates)),
            ])->withInput();
        }

        $existingCodes = Subject::whereIn('code', $codes)->pluck('code')->all();
        if (!empty($existingCodes)) {
            return back()->withErrors([
                'subjects' => 'Subject code(s) already exist: ' . implode(', ', $existingCodes),
            ])->withInput();
        }

        $validated = $request->validate([
            'grade_id' => ['required', 'exists:grades,id'],

            'subjects' => ['required', 'array'],

            'subjects.*.name' => ['required', 'string', 'max:255'],

            'subjects.*.code' => ['nullable', 'string', 'max:50'],

            'subjects.*.subject_types_id' => [
                'nullable',
                'exists:subject_types,id'
            ],

            'subjects.*.sort_order' => [
                'nullable',
                'integer'
            ],
        ]);

        $gradeId = $validated['grade_id'];

        // Pre-check: resolve names to existing subjects, detect duplicates in grade
        $names = collect($validated['subjects'])->pluck('name')->map(fn($n) => trim($n))->values();
        $existingSubjects = Subject::whereIn('name', $names)->get()->keyBy(fn($s) => trim($s->name));

        $existingGradeSubjects = GradeSubject::where('grade_id', $gradeId)
            ->whereIn('subject_id', $existingSubjects->pluck('id'))
            ->get()
            ->keyBy('subject_id');

        $conflictNames = [];
        foreach ($validated['subjects'] as $item) {
            $trimmedName = trim($item['name']);
            $subject = $existingSubjects->get($trimmedName);
            if ($subject && $existingGradeSubjects->has($subject->id)) {
                $conflictNames[] = $trimmedName;
            }
        }
        if (!empty($conflictNames)) {
            return back()->withErrors([
                'subjects' => 'Subject(s) already exist in this grade: ' . implode(', ', array_unique($conflictNames)),
            ])->withInput();
        }

        // Pre-check: detect sort_order conflicts
        $sortOrders = collect($validated['subjects'])->pluck('sort_order')->filter()->values()->all();
        if (!empty($sortOrders)) {
            $conflictingOrders = GradeSubject::where('grade_id', $gradeId)
                ->whereIn('sort_order', $sortOrders)
                ->pluck('sort_order')
                ->all();
            if (!empty($conflictingOrders)) {
                return back()->withErrors([
                    'subjects' => 'Sort order(s) already taken: ' . implode(', ', $conflictingOrders),
                ])->withInput();
            }
        }

        // Auto-assign sort_order for items without one
        $maxSortOrder = GradeSubject::where('grade_id', $gradeId)->max('sort_order') ?? 0;
        $autoIndex = 1;
        foreach ($validated['subjects'] as $i => $item) {
            if (empty($item['sort_order'])) {
                $validated['subjects'][$i]['sort_order'] = $maxSortOrder + $autoIndex;
                $autoIndex++;
            }
        }

        $createdSubjectIds = [];

        DB::transaction(function () use ($validated, $gradeId, &$createdSubjectIds) {

            foreach ($validated['subjects'] as $item) {

                $subject = Subject::firstOrCreate(
                    [
                        'name' => trim($item['name']),
                    ],
                    [
                        'code' => $item['code'] ?? null,
                        'subject_types_id' => $item['subject_types_id'],
                    ]
                );

                GradeSubject::firstOrCreate(
                    [
                        'grade_id' => $gradeId,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'sort_order' => $item['sort_order'] ?? null,
                    ]
                );

                $createdSubjectIds[] = $subject->id;
            }
        });

        // Auto-create GradeSubjectMarks from SubjectType template for all academic years linked to this grade
        $grade = Grade::with('academicYears')->find($gradeId);
        if ($grade) {
            $yearIds = $grade->academicYears->pluck('id')->toArray();
            $this->syncGradeSubjectMarks($gradeId, $createdSubjectIds, $yearIds);
        }

        return back()->with(
            'success',
            'Subjects added successfully.'
        );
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

    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('subjects', 'name')->ignore($subject->id)],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'grade_ids' => ['nullable', 'array'],
            'grade_ids.*' => ['exists:grades,id'],
        ]);

        $subject->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
        ]);

        if (isset($validated['grade_ids'])) {
            $oldGradeIds = $subject->grades()->pluck('grades.id')->toArray();
            $newGradeIds = $validated['grade_ids'];

            $subject->grades()->sync($newGradeIds);

            $removedGradeIds = array_diff($oldGradeIds, $newGradeIds);
            $addedGradeIds = array_diff($newGradeIds, $oldGradeIds);

            $changedGradeIds = array_merge($removedGradeIds, $addedGradeIds);
            $gradeYears = Grade::with('academicYears')
                ->whereIn('id', $changedGradeIds)
                ->get()
                ->keyBy('id')
                ->map(fn($g) => $g->academicYears->pluck('id')->toArray());

            foreach ($removedGradeIds as $gid) {
                $this->removeGradeSubjectMarks($gid, [$subject->id], $gradeYears[$gid] ?? []);
            }

            foreach ($addedGradeIds as $gid) {
                $this->syncGradeSubjectMarks($gid, [$subject->id], $gradeYears[$gid] ?? []);
            }
        }

        return back()->with('success', 'Subject updated successfully.');
    }

    public function destroy(Subject $subject)
    {
        $subject->delete();

        return back()->with('success', 'Subject deleted successfully.');
    }
}
