<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\User;
use Illuminate\Support\Facades\Auth;

class IndexController extends Controller
{
    public function index()
    {
        return view('app');
    }
	public function sucpay() {
    return redirect()->route('index')->with('success', 'Оплата прошла успешно');
  }
    public function getGroupVK()
    {
        return \App\Setting::query()->find(1)->vk_url;
    }
    public function getInfo()
    {
        return [
            'refshare' => \App\Setting::query()->find(1)->refshare
        ];
    }
    public function getBalance(Request $r)
    {
        $balance = User::where('api_token', $r->token)->select('balance')->first() ?? false;
        return $balance;
    }

    public function editUser(Request $r)
    {
        $user = $r->user();
        $username = strip_tags($r->username);

        if (!ctype_alnum($username)) {
            throw new \Exception('Никнейм может содержать только англ. буквы и цифры');
        }

        if ($username === 'ADMlN' || $username === 'ADM1N' || $username === 'MODER' || $username === 'admin2') {
            throw new \Exception('Никнейм может содержать только англ. буквы и цифры');
        }

        if (User::query()->where('username', $username)->first()) {
            throw new \Exception('Никнейм уже занят');
        }

        $user->update([
            'username' => $username
        ]);

        return [
            'success' => true
        ];
    }

    public function setPass(Request $r)
    {
        $user = $r->user();

        if ($user->vk_only == 0) {
            throw new \Exception('Ошибка!');
        }

        $user->password = $r->password;
        $user->vk_only = 0;
        $user->save();

        dd($user);

        return [
            'success' => true
        ];
    }

    public function setRef($id) {
        session_start();
        if(is_numeric($id) && User::where('id', $id)->first()) {
            $_SESSION['ref'] = $id;
        }

        return redirect('/')->with('modal', 'signup');
    }
}
