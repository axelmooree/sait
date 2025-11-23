<?php

namespace App\GraphQL\Mutations\Users;

use App\User;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type as GraphqlType;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Rebing\GraphQL\Support\Mutation;
use GraphQL\Type\Definition\Type;
use Closure;
use Auth;
use Illuminate\Support\Str;

class CreateUser extends Mutation
{
    protected $attributes = [
        'name' => 'CreateUser'
    ];

    public function type(): GraphqlType
    {
        return GraphQL::type('CreateUser');
    }

    public function args(): array
    {
        return [
            'username' => [
                'name' => 'username',
                'type' => Type::nonNull(Type::string())
            ],
            'password' => [
                'name' => 'password',
                'type' => Type::nonNull(Type::string())
            ],
            'password_confirm' => [
                'name' => 'password_confirm',
                'type' => Type::nonNull(Type::string())
            ]
        ];
    }

    protected function rules(array $args = []): array
    {
        return [
            'username' => ['required', 'min:4'],
            'password' => ['required', 'min:6'],
            'password_confirm' => ['required', 'min:6']
        ];
    }

    public function validationErrorMessages(array $args = []): array
    {
        return [
            'username.required' => 'Введите имя пользователя',
            'password.required' => 'Введите пароль',
            'password_confirm.required' => 'Введите второй пароль',
            'username.min' => 'Минимальное кол-во символов в имени: 4',
            'password.min' => 'Минимальное кол-во символов у пароля: 6',
            'password_confirm.min' => 'Минимальное кол-во символов у пароля: 6'
        ];
    }

    public function resolve(
        $root,
        $args,
        $context,
        ResolveInfo $resolveInfo,
        Closure $getSelectFields
    ) {
        session_start();

        if ($args['password'] !== $args['password_confirm']) {
            throw new \Exception('Пароли не совпадают');
        }

        $username = strip_tags($args['username']);

        if (!ctype_alnum($username)) {
            throw new \Exception('Никнейм может содержать только англ. буквы и цифры');
        }

        if (User::query()->where('username', $username)->first()) {
            throw new \Exception('Пользователь уже существует');
        }

        $ref = null;

        if (isset($_SESSION['ref'])) {
            $ref = $_SESSION['ref'];

            if (!User::query()->find($ref)) {
                $ref = null;
            }
        }

        $token = Str::random(60);

        User::query()->create([
            'username' => $username,
            'password' => hash('sha256', $args['password']),
            'is_vk' => 0,
            'api_token' => $token,
            'referral_use' => $ref,
            'created_ip' => $this->getIp(),
            'used_ip' => $this->getIp()
        ]);

        return [
            'token' => $token
        ];
    }

    public function getIp() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        return $ip;
    }
}
