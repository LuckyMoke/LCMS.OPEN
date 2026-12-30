<?php
require_once "libs/AliVibePay.Config.php";
class AutoPay
{
    static $payname = "alipay_vibepay";
    static $tpl     = PATH_CORE_PLUGIN . "payment/alipay_vibepay/tpl/";
    /**
     * @description: 必须 支付参数配置
     * @param array $order
     * @return array
     */
    public static function init($order)
    {
        global $_L;
        $order['payinfo'] = array_merge($order['payinfo'], [
            "notify_url" => "{$_L['url']['site']}paynotify/" . self::$payname . "/{$order['order']['order_no']}",
        ]);
        $config = new AliVibePayConfig($order['payinfo']);
        return [
            "config" => $config->get,
            "order"  => array_merge($order['order'], $order['other'] ?: []),
        ];
    }
    /**
     * @description: 必须 下单方法
     * @param array $order
     * @return {*}
     */
    public static function order($order)
    {
        global $_L;
        $init   = self::init($order);
        $order  = $init['order'];
        $VibePay = new AliVibePayOrder($init);
        $result = $VibePay->Page();
        $UA     = $_SERVER['HTTP_USER_AGENT'] ?: "";
        switch ($order['paytype']) {
            case 'h5':
                if (strpos($UA, 'MicroMessenger') !== false || strpos($UA, 'QQ/') !== false) {
                    $openInBrowser = true;
                }
                require LCMS::template(self::$tpl . "h5");
                break;
            default:
                require LCMS::template(self::$tpl . "pc");
                break;
        }
    }
    /**
     * @description: 必须 查询订单接口
     * @param array $order
     * @return array
     */
    public static function check($order)
    {
        $VibePay = new AliVibePayOrder(self::init($order));
        $result  = $VibePay->Query();
        if ($result['code'] == "10000" && in_array($result['trade_status'], ["TRADE_SUCCESS", "TRADE_FINISHED"], true)) {
            return [
                "code"     => 1,
                "msg"      => "订单已支付",
                "order_no" => $result['out_trade_no'],
            ];
        }
        return [
            "code" => 0,
            "msg"  => "订单未支付：" . ($result['sub_msg'] ?: $result['msg'] ?: $result['trade_status']),
        ];
    }
    /**
     * @description: 必须 退款接口
     * @param array $order
     * @return array
     */
    public static function repay($order)
    {
        $VibePay = new AliVibePayOrder(self::init($order));
        $result  = $VibePay->Refund();
        if ($result['code'] == "10000") {
            return [
                "code"     => 1,
                "msg"      => "退款成功",
                "order_no" => $result['out_trade_no'],
            ];
        }
        return [
            "code" => 0,
            "msg"  => "退款失败：" . ($result['sub_msg'] ?: $result['msg']),
        ];
    }
    /**
     * @description: 必须 支付后回调通知
     * @param {*}
     * @return array
     */
    public static function notify()
    {
        $Notify = new AliVibePayNotify();
        return $Notify->Check(self::$payname);
    }
}
