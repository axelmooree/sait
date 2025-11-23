<?php

namespace App\Http\Controllers;

use App\User;
use App\Payment;
use App\Withdraw;
use App\ReferralPayment;
use Illuminate\Http\Request;
use DB;

class WithdrawController extends Controller
{
    const SYSTEMS = [
        1 => [
            'title' => 'ЮMoney',
            'comission' => 0
        ],
        2 => [
            'title' => 'Payeer',
            'comission' => 0 
        ],
        4 => [
            'title' => 'Qiwi',
            'comission' => 5
        ],
        5 => [
            'title' => 'Beeline',
            'comission' => 0
        ],
        6 => [
            'title' => 'MegaFon',
            'comission' => 0
        ],
        7 => [
            'title' => 'MTS',
            'comission' => 0
        ],
        9 => [
            'title' => 'Visa',
            'comission' => 6,
            'plus' => 75
        ],
        10 => [
            'title' => 'MasterCard',
            'comission' => 0,
            'plus' => 0
        ],
        11 => [
            'title' => 'Tele2',
            'comission' => 0
        ],
        12 => [
            'title' => 'FKWallet',
            'comission' => 0
        ],
    ];

    private $icons = [
        1 => 'yoomoney.png',
        2 => 'payeericon.png',
        4 => 'qiwi.svg',
        5 => 'beelineicon.png',
        6 => 'megafonicon.png',
        7 => 'mtsicon.png',
        9 => 'visamc.png',
        10 => 'mcicon.png',
        11 => 'tele2.png',
        12 => 'fkwallet.png'
    ];

    private $month = [
        'января',
        'февраля',
        'марта',
        'апреля',
        'мая',
        'июня',
        'июля',
        'августа',
        'сентября',
        'октября',
        'ноября',
        'декабря'
    ];

    public function result(Request $r)
    {
        $order_id = $r->order_id;
        $user_order_id = $r->user_order_id;
        $status = $r->status;
        $amount = $r->amount;

        $sign = md5($this->config->wallet_id.$order_id.$user_order_id.$status.$amount.$this->config->wallet_secret);
        if($sign != $r->sign) return 'Bad sign!';

        if($status == 1) { // успешно выполнен
            Withdraw::query()->where('payment_id', $order_id)->update([
                'status' => 1
            ]);
        }

        if($status == 9) { // ошибка
            $withdraw = Withdraw::query()->where('payment_id', $order_id);

            $withdraw->where('payment_id', $order_id)->update([
                'status' => 2
            ]);

            User::where('id', $withdraw->first()->user_id)->update([
                'balance' => DB::raw('balance + ' . $withdraw->sumNoCom)
            ]);
        }

        return 'YES';
    }

    public function create(Request $r)
    {
        $sum = $r->get('sum');
        $wallet = strip_tags($r->get('wallet'));
        $system = $r->get('system');

        if ($sum < $this->config->min_withdraw_sum || !is_numeric($sum)) {
            return [
                'success' => false,
                'message' => 'Минимальная сумма вывода: ' . $this->config->min_withdraw_sum . ' руб'
            ];
        }

        if (!isset(self::SYSTEMS[$system])) {
            return [
                'success' => false,
                'message' => 'Выбранная платежная система не найдена'
            ];
        }

        if ($sum > $r->user()->balance) {
            return [
                'success' => false,
                'message' => 'Недостаточно средств на балансе'
            ];
        }

        if($r->user()->ban) {
            return [
                'success' => false,
                'message' => 'Ваш аккаунт заблокирован'
            ];
        }

        if ($system >= 4 && $system <= 7 || $system == 11) {
            if (strlen($wallet) < 8 || strlen($wallet) > 20 || !is_numeric($wallet)) {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }
        } else if ($system === 2) {
            if (substr($wallet, 0, 1) != "P") {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }

            if (!preg_match("/^[0-9]{7,11}$/", substr($wallet, 1))) {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }
        } else if($system == 12) {
            if (substr($wallet, 0, 1) != "F") {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }

            if (!preg_match("/^[0-9]{7,11}$/", substr($wallet, 1))) {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            } 
        } else if ($system === 1) {
            if (!preg_match("/41001\d{9,10}/", $wallet)) {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }
        } else if ($system === 9) {
            if (!preg_match("/^4[0-9]{12}(?:[0-9]{3})?$/", $wallet)) {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }
        } else if ($system === 10) {
            if (!preg_match("/^(5[1-5][0-9]{14}|2(22[1-9][0-9]{12}|2[3-9][0-9]{13}|[3-6][0-9]{14}|7[0-1][0-9]{13}|720[0-9]{12}))$/", $wallet)) {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }
        } else if ($system === 11) {
            if (!filter_var($wallet, FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'message' => 'Введите корректный кошелек'
                ];
            }
        }


        if(Payment::query()->where([['user_id', $r->user()->id], ['status', 1]])->sum('sum') < $this->config->min_dep_withdraw) return [
            'success' => false,
            'message' => 'Необходимо пополнить баланс на: ' . $this->config->min_dep_withdraw . ' руб'
        ];

        $pcount = Payment::query()->where([['user_id', $r->user()->id], ['status', 1]])->count();
        $psum = Payment::query()->where([['created_at', '>=', \Carbon\Carbon::today()->subDays($this->config->deposit_per_n)], ['user_id', $r->user()->id], ['status', 1]])->sum('sum');

        if($pcount >= 2 && $psum < $this->config->deposit_sum_n) return [
            'success' => false,
            'message' => 'Необходимо пополнить баланс на: ' . $this->config->deposit_sum_n . ' руб за последние ' . $this->config->deposit_per_n . ' дней'
        ];

        if(Withdraw::where('user_id', $r->user()->id)->where('status', 0)->count() >= $this->config->withdraw_request_limit) return [
            'success' => false,
            'message' => 'Дождитесь предыдущих выводов'
        ];

        if($r->user()->wager > 0) return [
            'success' => false,
            'message' => 'Вам необходимо отыграть еще ' . $r->user()->wager . ' руб'
        ];
        
        $sumNoCom = $sum;
        $minus = isset(self::SYSTEMS[$system]['plus']) ? self::SYSTEMS[$system]['plus'] : 0;
        $sumWithCom = $sum - ($sum / 100 * self::SYSTEMS[$system]['comission']) - $minus;

        Withdraw::query()->create([
            'user_id' => $r->user()->id,
            'sum' => $sumWithCom,
            'sumNoCom' => $sumNoCom,
            'wallet' => $wallet,
            'system' => $system
        ]);

        $r->user()->decrement('balance', $sumNoCom);

        return [
            'success' => true,
            'withdraws' => $this->getWithdrawsInUser($r->user()->id)
        ];
    }

    public function getWithdraws(Request $r)
    {
        return $this->getWithdrawsInUser($r->user()->id, $r->page ?? 1);
    }

    public function decline(Request $r)
    {
        $id = $r->get('id');

        $withdraw = Withdraw::query()->where([['user_id', $r->user()->id], ['status', 0], ['id', $id]])->first();

        if (!$withdraw) {
            return [
                'success' => false,
                'message' => 'Ошибка обновления статуса'
            ];
        }

        $withdraw->delete();

        $r->user()->increment('balance', $withdraw->sumNoCom);

        return [
            'success' => true,
            'sum' => $withdraw->sumNoCom,
            'withdraws' => $this->getWithdrawsInUser($withdraw->user_id)
        ];
    }

    private function getWithdrawsInUser($id, $page = 1)
    {
        $withdrawsUser = Withdraw::query()->where('user_id', $id)->orderBy('id', 'DESC')->limit(7 * $page)->get();
        $withdrawsCount = Withdraw::query()->where('user_id', $id)->orderBy('id', 'DESC')->count();
        $withdraws = [];

        foreach ($withdrawsUser as $withdraw) {
            $month = $this->getPrefix($withdraw) . $withdraw->created_at->format('d') . ' ' . $this->month[$withdraw->created_at->format('n') - 1];
            $wdth = [
                'id' => $withdraw->id,
                'date' => $withdraw->created_at->format('d.m.y H:i:s'),
                'wallet' => $withdraw->wallet,
                'icon' => $this->icons[$withdraw->system],
                'sum' => $withdraw->sum,
                'status' => $withdraw->status
            ];

            if (isset($withdraws[$month])) {
                $with = $withdraws[$month]['withdraws'];
                $with[] = $wdth;

                $withdraws[$month]['withdraws'] = $with;
            } else {
                $withdraws[$month] = [
                    'withdraws' => [$wdth]
                ];
            }
        }

        return [
            'list' => $withdraws,
            'count' => $withdrawsCount
        ];
    }
    public function getPrefix($withdraw) {
        if($withdraw->created_at->format('d-m-Y') == date("d-m-Y")) {
            return 'Сегодня, ';
        } elseif($withdraw->created_at->format('d-m-Y') == date("d-m-Y", time() - 86400)) {
            return 'Вчера, ';
        } else {
            return '';
        }
    }
}
