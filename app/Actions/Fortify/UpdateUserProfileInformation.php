<?php

namespace App\Actions\Fortify;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  mixed  $user
     * @param  array  $input
     * @return void
     */
    public function update($user, array $input)
    {
        $emailAlterado = mb_strtolower(trim((string) ($input['email'] ?? ''))) !== mb_strtolower((string) $user->email);

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'photo' => ['nullable', 'image', 'max:1024'],
        ])->after(function ($validator) use ($user, $input, $emailAlterado) {
            // O e-mail recupera a senha: trocá-lo exige a senha atual, mesmo em sessão aberta por certificado.
            if ($emailAlterado && !Hash::check((string) ($input['current_password'] ?? ''), $user->password)) {
                $validator->errors()->add('current_password', 'Informe sua senha atual para alterar o e-mail.');
            }
        })->validateWithBag('updateProfileInformation');


        // salva em storage/app/public/fotos
        //$path = $input['photo']->store('fotos', 'public');
        /*$nomeArquivo = $user->id . '.' . $input['photo']->getClientOriginalExtension();
        $path = $input['photo']->storeAs(
            'fotos',
            $nomeArquivo,
            'public'
        );

        // Exemplo: salvar no banco
        auth()->user()->update([
            'foto' => $path
        ]);*/

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
            $nomeArquivo = 'profile-photos/'.$user->id . '.' . $input['photo']->getClientOriginalExtension();
            //$hasname = $input['photo']->hashName()
            $disk = 'public';
            $antigo = 'profile-photos/'.$input['photo']->hashName();
            $novo   = $nomeArquivo;

            if (Storage::disk($disk)->exists($antigo)) {
                Storage::disk($disk)->delete($novo);
                Storage::disk($disk)->move($antigo, $novo);
            }
            
            auth()->user()->update([
                'profile_photo_path' => $novo
            ]);
        }

        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
        ] + ($emailAlterado ? ['email_verified_at' => null] : []))->save();

        if ($emailAlterado) {
            $user->sendEmailVerificationNotification();
        }
    }
}
