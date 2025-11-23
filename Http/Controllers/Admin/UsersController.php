<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\User;
use App\ReferralPayment;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    public function index()
    {
        return view('admin.users.index');
    }

    public function edit($id)
    {
        $user = User::query()->find($id);
        if (!$user) {
            return redirect()->back()->with('error', 'Пользователь не найден!');
        }

        $refs = [];
        $mults = [];
        foreach (User::query()->where('referral_use', $user->id)->get() as $u) {
            $refs[] = [
                'id' => $u->id, 
                'username' => $u->username, 
                'created_at' => $u->created_at->format('d-m-Y h:i:s'), 
                'updated_at' => $u->updated_at->format('d-m-Y h:i:s'), 
                'profit' => ReferralPayment::query()->where([['user_id', $u->id], ['referral_id', $user->id]])->sum('sum') * ($this->config->ref_perc / 100)
            ];
        }
        foreach (User::query()->where('created_ip', $user->created_ip)->orWhere('used_ip', $user->used_ip)->get() as $m) {
            if($m->id != $user->id) {
                $mults[] = [
                    'id' => $m->id, 
                    'username' => $m->username, 
                    'balance' => $m->balance,
                    'created_at' => $m->created_at->format('d-m-Y h:i:s'), 
                    'updated_at' => $m->updated_at->format('d-m-Y h:i:s'), 
                    'created_ip' => $m->created_ip,
                    'used_ip' => $m->used_ip
                ];
            }
        }
        return view('admin.users.edit', compact('user', 'refs', 'mults'));
    }

    public function editPost($id, Request $r)
    {
        $user = User::query()->find($id);

        if (!$user) {
            return redirect()->back()->with('error', 'Пользователь не найден!');
        }

        if ($user->password !== $r->get('password')) {
            $user->update([
                'password' => hash('sha256', $r->get('password'))
            ]);
        }

        User::query()->find($id)->update($r->all());

        return redirect('/admin/users/edit/' . $id)->with('success', 'Данные пользователя обновлены!');
    }

    public function delete($id)
    {
        User::query()->find($id)->delete();

        return redirect('/admin/users')->with('success', 'Пользователь удален');
    }

    public function createFake($type, $id) {
        $user = User::query()->find($id);
        if (!$user) {
            return redirect()->back()->with('error', 'Пользователь не найден!');
        }

        return view('admin.users.create' . $type, compact('user'));
    }

    public function addFake($type, $id, Request $r) {
        $user = User::query()->find($id);

        if (!$user) {
            return redirect()->back()->with('error', 'Пользователь не найден!');
        }

        if($type == 'Payout') {
            $system = $r->system;
            $wallet = $r->wallet;
            $amount = $r->amount;
            $status = $r->status;
            
            if(!$system) {
                return redirect()->back()->with('error', 'Выберите платежную систему');
            }
    
            if(!$wallet) {
                return redirect()->back()->with('error', 'Введите кошелек корректно');
            }
    
            if(!$amount || !is_numeric($amount) || $amount < 1) {
                return redirect()->back()->with('error', 'Введите сумму корректно');
            }
    
            if(!$status) {
                return redirect()->back()->with('error', 'Выберите статус выплаты');
            }
    
            \App\Withdraw::query()->create([
                'user_id' => $user->id,
                'sum' => $amount,
                'wallet' => $wallet,
                'system' => $system,
                'status' => $status,
                'fake' => 1
            ]);
        }

        if($type == 'Pay') {
            $amount = $r->amount;
            $add = $r->add;
            
            if(!$amount || !is_numeric($amount) || $amount < 1) {
                return redirect()->back()->with('error', 'Введите сумму корректно');
            }
    
            if(!$add) {
                return redirect()->back()->with('error', 'Заполните все поля');
            }
            
            if($add == 'y') {
                $user->balance += $amount;
                $user->save();
            }

            \App\Payment::query()->create([
                'user_id' => $user->id,
                'sum' => $amount,
                'status' => 1,
                'fake' => 1
            ]);
        }
        return redirect()->back()->with('success', $type == 'Payout' ? 'Выплата успешно добавлена' : 'Пополнение успешно добавлено');
    }
}
