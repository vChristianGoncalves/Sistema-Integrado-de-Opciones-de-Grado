<?php

namespace App\Http\Requests;

use App\Models\Modality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /estudiantes/me/inscripciones (multipart/form-data)
 *   modality_id, fields[clave], documents[clave][], observations, accept_terms, accept_data_policy
 *
 * Las reglas de fields y documents salen de la definición de la modalidad (columnas fields/documents),
 * igual que el paso 3 del frontend.
 */
class StoreInscriptionRequest extends FormRequest
{
    private const TEXT_MAX = 255;

    private const TEXTAREA_MAX = 2000;

    private ?Modality $modality = null;

    private bool $modalityResolved = false;

    public function authorize(): bool
    {
        return true; // el rol se controla en la ruta (role:student)
    }

    public function modality(): ?Modality
    {
        if (! $this->modalityResolved) {
            $id = $this->input('modality_id');
            $this->modality = is_string($id) ? Modality::where('active', true)->find($id) : null;
            $this->modalityResolved = true;
        }

        return $this->modality;
    }

    public function rules(): array
    {
        $rules = [
            'modality_id' => ['required', 'string', Rule::exists('modalities', 'id')->where('active', true)],
            'observations' => ['nullable', 'string', 'max:'.self::TEXTAREA_MAX],
            'accept_terms' => ['accepted'],
            'accept_data_policy' => ['accepted'],
            'fields' => ['nullable', 'array'],
            'documents' => ['nullable', 'array'],
        ];

        $modality = $this->modality();
        if (! $modality) {
            return $rules;
        }

        foreach ($modality->fields as $field) {
            $fieldRules = [$field['required'] ?? false ? 'required' : 'nullable', 'string'];

            $fieldRules[] = match ($field['type'] ?? 'text') {
                'email' => 'email',
                'textarea' => 'max:'.self::TEXTAREA_MAX,
                'select' => Rule::in($field['options'] ?? []),
                default => 'max:'.self::TEXT_MAX,
            };
            if (($field['type'] ?? null) === 'email') {
                $fieldRules[] = 'max:'.self::TEXT_MAX;
            }

            $rules["fields.{$field['key']}"] = $fieldRules;
        }

        foreach ($modality->documents as $document) {
            $key = $document['key'];
            $maxFiles = ($document['multiple'] ?? false) ? 5 : 1;
            $extensions = $this->extensions($document['accept'] ?? '.pdf');

            $rules["documents.{$key}"] = [($document['required'] ?? false) ? 'required' : 'nullable', 'array', "max:{$maxFiles}"];
            $rules["documents.{$key}.*"] = [
                'file',
                'max:'.((int) ($document['maxSizeMB'] ?? 10) * 1024), // KB
                'extensions:'.implode(',', $extensions),
                'mimes:'.implode(',', $extensions), // revisa el contenido real, no solo el nombre
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->modality()?->fields ?? [] as $field) {
            $attributes["fields.{$field['key']}"] = '«'.$field['label'].'»';
        }
        foreach ($this->modality()?->documents ?? [] as $document) {
            $attributes["documents.{$document['key']}"] = '«'.$document['label'].'»';
            $attributes["documents.{$document['key']}.*"] = '«'.$document['label'].'»';
        }

        return $attributes;
    }

    public function messages(): array
    {
        return [
            'modality_id.required' => 'Selecciona una modalidad.',
            'modality_id.exists' => 'La modalidad seleccionada no existe o no está disponible.',
            'accept_terms.accepted' => 'Debes aceptar el Reglamento de Investigación (Res. 617 de 2024).',
            'accept_data_policy.accepted' => 'Debes autorizar el tratamiento de datos personales.',
            'documents.*.required' => 'Debes adjuntar :attribute.',
        ];
    }

    /** ".pdf,.docx" -> ['pdf', 'docx'] */
    private function extensions(string $accept): array
    {
        return collect(explode(',', $accept))
            ->map(fn ($ext) => strtolower(ltrim(trim($ext), '.')))
            ->filter()
            ->values()
            ->all() ?: ['pdf'];
    }

    /** Valores de los campos definidos por la modalidad (descarta claves desconocidas). */
    public function fieldValues(): array
    {
        $values = [];
        foreach ($this->modality()->fields as $field) {
            $value = trim((string) $this->input("fields.{$field['key']}", ''));
            if ($value !== '') {
                $values[$field['key']] = $value;
            }
        }

        return $values;
    }
}
