<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Contracts\Validation\Validator;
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
            "fullName" => "required|string|max:255",
            "nickname" => "required|string|max:255",
            "email" => "required|string|email|max:255",
            "passport" => "nullable|string|max:255|required_without:rg",
            "rg" => "nullable|string|max:255|required_without:passport",
            "phone" => "required|string|max:255",
            "affiliation" => "required|string|max:255",
            "position" => "required|string|max:255",
            "department" => "required|string|max:255",
            "cep" => "required|string|max:255",
            "address" => "required|string|max:255",
            "city" => "required|string|max:255",
            "state" => "required|string|max:255",
            "country" => "required|string|max:255",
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

    /**
     * Redireciona com retenção mínima de old input: somente os campos do
     * formulário de inscrição são repopulados, descartando chaves extras.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function failedValidation(Validator $validator)
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        $exception = $validator->getException();

        $exception = (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());

        $exception->response = redirect($this->getRedirectUrl())
            ->withInput($this->only(array_keys($this->rules())))
            ->withErrors($validator, $this->errorBag);

        throw $exception;
    }
}
