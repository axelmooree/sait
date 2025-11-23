<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'title',
        'description',
        'keywords',
        'kassa_id',
        'kassa_secret1',
        'kassa_secret2',
        'kassa_key',
        'xmpay_id',
        'xmpay_public',
        'xmpay_secret',
        'wallet_id',
        'wallet_secret',
        'wallet_desc',
        'min_payment_sum',
        'min_bonus_sum',
        'min_withdraw_sum',
        'deposit_per_n',
        'deposit_sum_n',
        'withdraw_request_limit',
        'bot_timer',
        'min_dep_withdraw',
        'vk_url',
        'vk_id',
        'vk_token',
        'refshare',
        'file_version',
        'connect_bonus',
        'antiminus'
    ];
}
