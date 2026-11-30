<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            "fullName" => "required",
            "nickname" => "required",
            "email" => "required",
            "passport" => "required_if:rg,==,null",
            "rg" => "required_if:passport,==,null",
            "phone" => "required",
            "affiliation" => "required",
            "position" => "required",
            "department" => "required",
            "cep" => "required",
            "address" => "required",
            "city" => "required",
            "state" => "required",
            "country" => "required",
            "privacy_consent" => "required|accepted",
            "consent_version" => [
                "required",
                "string",
                Rule::in([Registration::privacyNoticeVersion()]),
            ],
        ];
    }

    /**
     * Mensagens de validação do aviso de privacidade.
     *
     * @return array
     */
    public function messages()
    {
        return [
            "privacy_consent.required" => "É necessário ler e aceitar o aviso de privacidade para concluir a inscrição.",
            "privacy_consent.accepted" => "É necessário aceitar o aviso de privacidade para concluir a inscrição.",
            "consent_version.required" => "A versão do aviso de privacidade não foi informada.",
            "consent_version.in" => "A versão do aviso de privacidade expirou. Recarregue o formulário e tente novamente.",
        ];
    }
}
