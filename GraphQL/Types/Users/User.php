<?php


namespace App\GraphQL\Types\Users;

use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Type as GraphQLType;

class User extends GraphQLType
{
    protected $attributes = [
        'name' => 'User',
        'description' => 'Информация пользователя',
        'model' => \App\User::class
    ];

    public function fields(): array
    {
        return [
            'id' => [
                'type' => Type::nonNull(Type::int()),
                'description' => 'ID пользователя'
            ],
            'username' => [
                'type' => Type::nonNull(Type::string()),
                'description' => 'Имя пользователя'
            ],
            'balance' => [
                'type' => Type::nonNull(Type::float()),
                'description' => 'Баланс пользователя'
            ],
            'is_vk' => [
                'type' => Type::nonNull(Type::boolean()),
                'description' => 'Авторизация через ВК'
            ],
            'vk_id' => [
                'type' => Type::int(),
                'description' => 'ID вк'
            ],
            'vk_username' => [
                'type' => Type::string(),
                'description' => 'Имя пользователя вк'
            ],
            'is_admin' => [
                'type' => Type::nonNull(Type::int()),
                'description' => 'Привилегия Адинистратор'
            ],
            'bonus_use' => [
                'type' => Type::nonNull(Type::int()),
                'description' => 'Бонус за привязку'
            ],
            'ban' => [
                'type' => Type::nonNull(Type::int()),
                'description' => 'Блокировка аккаунта'
            ],
            'ban_reason' => [
                'type' => Type::string(),
                'description' => 'Причина блокировки'
            ],
            'tg_bonus' => [
                'type' => Type::int(),
                'description' => 'Тг бонус'
            ]
        ];
    }
}
