<?php

namespace App;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $table = 'users';

    protected $fillable = [
        'username', 
        'password', 
        'api_token', 
        'game_token',
        'game_token_date',
        'balance', 
        'is_vk', 
        'vk_id', 
        'vk_username', 
        'dice', 
        'hid', 
        'mines_game', 
        'mines_is_active', 
        'referral_use', 
        'referral_use_promo', 
        'is_bot', 
        'created_ip', 
        'used_ip', 
        'is_admin', 
        'is_youtuber',
        'is_loser',
        'ban', 
        'ban_reason',
        'wager',
        'ref_perc',
        'available_ref_balance',
        'bonus_use', 
        'coinflip',
        'slots',
        'httpref',
        'tg_bonus'
    ];

    protected $hidden = [
        'remember_token',
    ];
}
