<?php

namespace App\Http\Controllers;

use App\Payment;
use App\User;
use App\Setting;
use App\ReferralPayment;
use App\Promocode;
use App\PromocodeActivation;
use Illuminate\Http\Request;

use DB;

class PaymentController extends Controller
{
    protected $SYSTEMS = [
	'linepay' => [
            'kassa' => 'linepay',
            'method' => 'linepay'
        ],
        'qiwi' => [
            'kassa' => 'qpay',
            'method' => 'qiwi'
        ],
        'yoomoney' => [
            'kassa' => 'getpay',
            'method' => 'ym'
        ],
        'fkwallet' => [
            'kassa' => 'freekassa',
            'method' => '1'
        ],
        'freekassa' => [
            'kassa' => 'freekassa',
            'method' => ''
        ],
    ];

    public function __construct() 
    {
        parent::__construct();
        $this->user = $this->auth;
    }

    public function create(Request $r)
    {   
        $sum = $r->get('sum');
        $system = $r->get('system');
        $code = $r->get('promo');
        
        if($this->SYSTEMS[$system]['method'] == '' && $system !== 'freekassa') {
            return [
                'success' => false,
                'message' => 'Данный способ оплаты отключен'
            ];
        }

        if ($sum < $this->config->min_payment_sum) {
            return [
                'success' => false,
                'message' => 'Минимальная сумма пополнения: ' . $this->config->min_payment_sum . ' руб.'
            ];
        }

        if($code) {
            $promo = Promocode::query()->where('name', $code)->first();

            if (!$promo) {
                return [
                    'success' => false,
                    'message' => 'Промокод не найден'
                ];
            }
    
            $allUsed = PromocodeActivation::query()->where('promo_id', $promo->id)->count('id');
    
            if ($allUsed >= $promo->activation) {
                return [
                    'success' => false,
                    'message' => 'Промокод закончился'
                ];
            }

            $used = PromocodeActivation::query()->where([['promo_id', $promo->id], ['user_id', $this->user->id]])->first();

            if ($used) {
                return [
                    'success' => false,
                    'message' => 'Вы уже использовали этот код'
                ];
            }

            if ($promo->type == 'balance') {
                return [
                    'success' => false,
                    'message' => 'Активируйте промокод в разделе бонусы'
                ];
            }

            if(User::where([['created_ip', $this->user->created_ip], ['ban', 0]])->count() >= 5 || User::where([['used_ip', $this->user->used_ip], ['ban', 0]])->count() >= 5) {
                return [
                    'success' => false,
                    'message' => 'У вас есть мультиаккаунты. Вы не можете активировать промокод'
                ];
            }

            PromocodeActivation::query()->create([
                'promo_id' => $promo->id,
                'user_id' => $this->user->id,
                'type' => 'deposit'
            ]);
        }
        
        $kassa = $this->SYSTEMS[$system]['kassa'];
        $method = $this->SYSTEMS[$system]['method'];

        $payment = Payment::query()->create([
            'user_id' => $r->user()->id,
            'sum' => $sum,
            'code' => $code
        ]);

        switch($kassa) {
            case 'qpay':
                $m_id = '';
                $m_secret_1 = '';
                $amount = $sum;
                $order_id = $payment->id;
                $sign = md5($m_id.'|'.$m_secret_1.'|'.$amount.'|'.$order_id); 
        
                $url = "https://ezzpay.top/pay?order_id=".$order_id."&m_id=".$m_id."&amount=".$amount."&sign=".$sign;
				
				 return [
            'success' => true,
            'url' => $url
        ];
            break;
			
			
            
           
        }
    }

    public function get(Request $r)
    {
        $paymentsUser = Payment::query()->where([['user_id', $r->user()->id], ['status', 1]])->orderBy('id', 'desc')->limit(10)->get();
        $payments = [];

        foreach ($paymentsUser as $payment) {
            $payments[] = [
                'id' => $payment->id,
                'time' => $payment->updated_at->format('d.m.y h:i:s'),
                'sum' => $payment->sum
            ];
        }

        return $payments;
    }

    public function qpayHandle(Request $r)
    {
        $payment = Payment::query()->find($r->order_id);
        if (!$payment || $payment->status) die('Not found payment');
        if (intval($payment->sum) !== intval($r->amount)) die('Invalid sum');

        $payment->update([
            'status' => 1
        ]);

        $user = User::query()->find($payment->user_id);

        if ($user) 
        {
            $amount = $payment->sum;

            if($payment->code) 
            {
                $promo = Promocode::query()->where('name', $payment->code)->first();
                if($promo->id) 
                {
                    $amount += $amount * ($promo->sum / 100);
                    $user->increment('wager', ($payment->sum * ($promo->sum / 100)) * $promo->wager);
                }
            }

            $amount += $payment->sum * 0.03;
            $user->increment('balance', $amount);

            if (!is_null($user->referral_use)) {
                $referral = User::query()->find($user->referral_use);

                if ($referral) {
                    if($referral->ref_perc > 0) {
                        $this->config->ref_perc = $referral->ref_perc;
                    }
                    $referral->increment('balance', $payment->sum * ($this->config->ref_perc / 100));
                }
                ReferralPayment::create([
                    'user_id' => $user->id,
                    'referral_id' => $referral->id,
                    'sum' => $payment->sum
                ]);
            }
        }

        die('OK');
    }

    public function getPayHandle(Request $r)
    {
        $secret = "";

        $sign = md5($_REQUEST['WALLET_ID'].':'.$_REQUEST['SUM'].':'.$_REQUEST['ORDER_ID'].':'.$secret);
    
        if ($sign != $_REQUEST['SIGN']) {
            return 'wrong sign';
        }

        $payment = Payment::query()->find($r->ORDER_ID);
        if (!$payment || $payment->status) die('Not found payment');
        if (intval($payment->sum) !== intval($r->SUM)) die('Invalid sum');

        $payment->update([
            'status' => 1
        ]);

        $user = User::query()->find($payment->user_id);

        if ($user) 
        {
            $amount = $payment->sum;

            if($payment->code) 
            {
                $promo = Promocode::query()->where('name', $payment->code)->first();
                if($promo->id) 
                {
                    $amount += $amount * ($promo->sum / 100);
                    $user->increment('wager', ($payment->sum * ($promo->sum / 100)) * $promo->wager);
                }
            }

            $amount += $payment->sum * 0.03;
            $user->increment('balance', $amount);

            if (!is_null($user->referral_use)) {
                $referral = User::query()->find($user->referral_use);

                if ($referral) {
                    if($referral->ref_perc > 0) {
                        $this->config->ref_perc = $referral->ref_perc;
                    }
                    $referral->increment('balance', $payment->sum * ($this->config->ref_perc / 100));
                }
                ReferralPayment::create([
                    'user_id' => $user->id,
                    'referral_id' => $referral->id,
                    'sum' => $payment->sum
                ]);
            }
        }

        die('OK');
    }

    public function handle(Request $r)
    {
        if(!in_array($this->getIp(), ['168.119.157.136', '168.119.60.227', '138.201.88.124', '136.243.38.147', '136.243.38.149', '136.243.38.150', '136.243.38.151', '136.243.38.189', '136.243.38.108']))
            die('hacking attempt!');
        $sign = md5($r->MERCHANT_ID.':'.$r->AMOUNT.':'.$this->config->kassa_secret2.':'.$r->MERCHANT_ORDER_ID);
        if($sign != $r->SIGN) die('wrong sign!');

        $payment = Payment::query()->find($r->MERCHANT_ORDER_ID);
        if (!$payment || $payment->status) die('Not found payment');
        if (intval($payment->sum) !== intval($r->AMOUNT)) die('Invalid sum');

        $payment->update([
            'status' => 1
        ]);

        $user = User::query()->find($payment->user_id);

        if ($user) 
        {
            $amount = $payment->sum;

            if($payment->code) 
            {
                $promo = Promocode::query()->where('name', $payment->code)->first();
                if($promo->id) 
                {
                    $amount += $amount * ($promo->sum / 100);
                    $user->increment('wager', ($payment->sum * ($promo->sum / 100)) * $promo->wager);
                }
            }

            $amount += $payment->sum * 0.03;
            $user->increment('balance', $amount);

            if (!is_null($user->referral_use)) {
                $referral = User::query()->find($user->referral_use);

                if ($referral) {
                    if($referral->ref_perc > 0) {
                        $this->config->ref_perc = $referral->ref_perc;
                    }
                    $referral->increment('balance', $payment->sum * ($this->config->ref_perc / 100));
                }
                ReferralPayment::create([
                    'user_id' => $user->id,
                    'referral_id' => $referral->id,
                    'sum' => $payment->sum
                ]);
            }
        }

        die('YES');
    }

     public function lp(Request $r)
	 {
      

      $payment = Payment::where('id', $r->order_id)->first();
        if(!$payment) return 'Payment (id: '.$r->order_id.') not found';
        if (intval($payment->sum) !== intval($r->amount)) die('Invalid amount');

        $payment->update([
            'status' => 1
        ]);

        $user = User::where('id', $payment->user_id)->first();
		if(!$user) return 'User not found';

        if ($user) 
        {
            $amount = $payment->sum;

            if($payment->code) 
            {
                $promo = Promocode::query()->where('name', $payment->code)->first();
                if($promo->id) 
                {
                    $amount += $amount * ($promo->sum / 100);
                    $user->increment('wager', ($payment->sum * ($promo->sum / 100)) * $promo->wager);
                }
            }

            $amount += $payment->sum * 0.03;
            $user->increment('balance', $amount);

            if (!is_null($user->referral_use)) {
                $referral = User::query()->find($user->referral_use);

                if ($referral) {
                    if($referral->ref_perc > 0) {
                        $this->config->ref_perc = $referral->ref_perc;
                    }
                    $referral->increment('balance', $payment->sum * ($this->config->ref_perc / 100));
                }
                ReferralPayment::create([
                    'user_id' => $user->id,
                    'referral_id' => $referral->id,
                    'sum' => $payment->sum
                ]);
            }
        }

        die('YES');
    }
	
    public function getIP() {
    if(isset($_SERVER['HTTP_X_REAL_IP'])) return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'];
    }
}
