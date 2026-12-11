<?php

namespace App\Http\Requests;

use App\Models\Assessment;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class UpdateAssessmentRequest extends FormRequest
{
    /**
     * Seuls ADMIN et TEACHER modifient une évaluation (403 sinon).
     */
    public function authorize(): bool
    {
        return Assessment::canBeManagedBy($this->user());
    }

    /**
     * Mêmes règles qu'à la création, mais chaque champ est facultatif (sometimes).
     * Pour les vérifications croisées, on prend la nouvelle valeur si elle est envoyée, sinon l'actuelle.
     * Le verrou (409) et les règles liées aux notes déjà saisies sont dans AssessmentService.
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'assessment_type_id' => ['sometimes', 'required', 'integer', 'exists:assessment_types,id'],
            'class_subject_id' => ['sometimes', 'required', 'integer', 'exists:class_subjects,id'],
            'academic_period_id' => [
                'sometimes', 'required', 'integer', 'exists:academic_periods,id',
            ],
            'grading_scale_id' => ['sometimes', 'required', 'integer', 'exists:grading_scales,id'],
            'max_score' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'weight' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:100'],
            'assessment_date' => ['sometimes', 'required', 'date'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * Vérifications croisées, faites après les règles simples :
     * la période doit être de l'année de la classe, et max_score ne doit pas dépasser le barème.
     * On les fait ici (et pas sur un seul champ) car changer la matière seule doit aussi être vérifié.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Assessment $assessment */
                $assessment = $this->route('assessment');

                $classSubjectId = $this->input('class_subject_id', $assessment->class_subject_id);
                $periodId = $this->input('academic_period_id', $assessment->academic_period_id);
                $scaleId = $this->input('grading_scale_id', $assessment->grading_scale_id);
                $maxScore = $this->input('max_score', $assessment->max_score);

                $classYear = Assessment::locateClassSubject($classSubjectId)?->academic_year_id;
                $periodYear = DB::table('academic_periods')->where('id', $periodId)->value('academic_year_id');
                if ($classYear !== null && $periodYear !== null && (int) $classYear !== (int) $periodYear) {
                    $validator->errors()->add('academic_period_id', "La période ne correspond pas à l'année scolaire de la classe.");
                }

                $scaleMax = DB::table('grading_scales')->where('id', $scaleId)->value('maximum_score');
                if ($scaleMax !== null && (float) $maxScore > (float) $scaleMax) {
                    $validator->errors()->add('max_score', "La note maximale ne peut pas dépasser le maximum du barème ($scaleMax).");
                }
            },
        ];
    }
}
