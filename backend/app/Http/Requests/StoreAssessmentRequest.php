<?php

namespace App\Http\Requests;

use App\Models\Assessment;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreAssessmentRequest extends FormRequest
{
    /**
     * Seuls ADMIN et TEACHER créent une évaluation (403 sinon).
     */
    public function authorize(): bool
    {
        return Assessment::canBeManagedBy($this->user());
    }

    /**
     * Règles de création d'une évaluation.
     * class_id et academic_year_id ne sont pas demandés : le service les déduit de la matière de la classe.
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'assessment_type_id' => ['required', 'integer', 'exists:assessment_types,id'],
            'class_subject_id' => ['required', 'integer', 'exists:class_subjects,id'],
            'academic_period_id' => [
                'required', 'integer', 'exists:academic_periods,id',
                $this->periodMatchesClassYear(...),
            ],
            'grading_scale_id' => ['required', 'integer', 'exists:grading_scales,id'],
            'max_score' => [
                'required', 'numeric', 'gt:0',
                $this->maxScoreWithinScale(...),
            ],
            'weight' => ['required', 'numeric', 'gt:0', 'max:100'],
            'assessment_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * La période doit appartenir à la même année scolaire que la classe de la matière.
     * On lit les tables directement : le modèle ClassSubject (Dev 2) n'est pas encore complet.
     */
    private function periodMatchesClassYear(string $attribute, mixed $value, Closure $fail): void
    {
        $classYear = Assessment::locateClassSubject($this->input('class_subject_id'))?->academic_year_id;
        $periodYear = DB::table('academic_periods')->where('id', $value)->value('academic_year_id');

        if ($classYear !== null && $periodYear !== null && (int) $classYear !== (int) $periodYear) {
            $fail("La période ne correspond pas à l'année scolaire de la classe.");
        }
    }

    /**
     * La note maximale ne peut pas dépasser le maximum du barème (colonne maximum_score).
     */
    private function maxScoreWithinScale(string $attribute, mixed $value, Closure $fail): void
    {
        $scaleMax = DB::table('grading_scales')->where('id', $this->input('grading_scale_id'))->value('maximum_score');

        if ($scaleMax !== null && is_numeric($value) && (float) $value > (float) $scaleMax) {
            $fail("La note maximale ne peut pas dépasser le maximum du barème ($scaleMax).");
        }
    }
}
