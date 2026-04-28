<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class SaveBuilderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project_data' => ['required', 'array'],
            'project_data.panels' => ['required', 'array', 'size:3'],
            'project_data.panels.*.id' => ['required', 'string'],
            'project_data.panels.*.layers' => ['present', 'array'],
            'project_data.panels.*.layers.*.type' => ['required', 'string', 'in:asset,text'],
            'project_data.panels.*.layers.*.layerId' => ['required', 'string'],
            'project_data.panels.*.layers.*.x' => ['required', 'numeric'],
            'project_data.panels.*.layers.*.y' => ['required', 'numeric'],
            'project_data.panels.*.layers.*.scaleX' => ['required', 'numeric'],
            'project_data.panels.*.layers.*.scaleY' => ['required', 'numeric'],
            'project_data.panels.*.layers.*.rotation' => ['required', 'numeric'],
            'project_data.panels.*.layers.*.opacity' => ['required', 'numeric', 'between:0,1'],
            'project_data.panels.*.layers.*.zIndex' => ['required', 'integer'],
            'project_data.panels.*.layers.*.visible' => ['required', 'boolean'],
            // Asset layer fields
            'project_data.panels.*.layers.*.assetId' => ['required_if:project_data.panels.*.layers.*.type,asset', 'integer'],
            // Text layer fields
            'project_data.panels.*.layers.*.text' => ['required_if:project_data.panels.*.layers.*.type,text', 'nullable', 'string', 'max:1000'],
            'project_data.panels.*.layers.*.fontSize' => ['nullable', 'numeric', 'between:8,200'],
            'project_data.panels.*.layers.*.fontFamily' => ['nullable', 'string', 'max:100'],
            'project_data.panels.*.layers.*.fontColor' => ['nullable', 'string', 'max:50'],
            'project_data.panels.*.layers.*.fontStyle' => ['nullable', 'string', 'max:50'],
            'project_data.panels.*.layers.*.align' => ['nullable', 'string', 'in:left,center,right'],
            'project_data.panels.*.layers.*.width' => ['nullable', 'numeric'],
            'project_data.panels.*.layers.*.height' => ['nullable', 'numeric'],
        ];
    }
}
