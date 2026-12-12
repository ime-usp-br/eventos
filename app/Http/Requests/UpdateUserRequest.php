<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($this->route()->user->id),
            ],
            'roles' => 'required|array|min:1',
        ];

        return $rules;
    }

    public function messages()
    {
        return [
            'name.required' => 'É necessário informar o nome do usuário.',
            'email.required' => 'É necessário informar o e-mail do usuário.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.unique' => 'Este e-mail já está em uso por outro usuário.',
            'roles.required' => 'Você deve escolher ao menos um perfil.',
            'roles.min' => 'Você deve escolher ao menos um perfil.',
        ];
    }

    /**
     * Redireciona com retenção mínima de old input: somente os campos do
     * formulário de usuário são repopulados, descartando chaves extras.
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
