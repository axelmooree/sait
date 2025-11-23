<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Withdraw;
use App\User;
use Illuminate\Http\Request;

class WithdrawsController extends Controller
{
    public function index()
    {
        return view('admin.withdraws.index');
    }

    public function setStatus($id, $status)
    {
        $withdraw = Withdraw::query()->find($id);

        if(!$withdraw) return redirect()->back()->with('error', 'Выплата отменена пользователем');
        if($withdraw->status > 0) return redirect()->back()->with('error', 'Статус выплаты уже изменен ранее');

        if($status == 2) {
            $user = User::where('id', $withdraw->user_id)->first();
            $user->balance += Withdraw::where('id', $id)->first()->sum;
            $user->save();
            $withdraw->update([
                'status' => $status
            ]);
            return redirect()->back()->with('success', 'Выплата #'.$id.' отменена!');
        }

        $system = 0;

        switch($withdraw->system) {
            case 1:
                $system = 45;
            break;
            case 2:
                $system = 114;
            break;
            case 4:
                $system = 63;
            break;
            case 5:
                $system = 83;
            break;
            case 6:
                $system = 82;
            break;
            case 7:
                $system = 84;
            break;
            case 9:
                $system = 94;
            break;
            case 10:
                $system = 94;
            break;
            case 11:
                $system = 133;
            break;
            default:
                return redirect()->back()->with('error', 'Платежная система не найдена');
            break;
        }

        $fk_id = $this->config->wallet_id;
        $fk_secret = $this->config->wallet_secret;
        $data_fk = [
			'wallet_id' => $fk_id,
			'purse' => $withdraw->wallet,
			'amount'=> $withdraw->sum,
			'desc' => 'Cabura.ws',
			'currency' => $system,
			'sign' => md5($fk_id.$system.round($withdraw->sum, 2).$withdraw->wallet.$fk_secret),
			'action' => 'cashout'
		];

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'https://www.fkwallet.ru/api_v1.php');
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data_fk);
		$result = curl_exec($ch);
		$c_errors = curl_error($ch);
		curl_close($ch);

		$result = json_decode($result, true);
		$res = $result['desc'];

		if($res != 'Payment send') return redirect()->route('admin.withdraws')->with('error', 'Err: '.$res);

        $withdraw->update([
            'status' => $status
        ]);
        return redirect()->back()->with('success', 'Выплата #'.$id.' отправлена!');
    }
}
