<?php
class AliVibePayNotify
{
    /**
     * @description: 异步通知验签及校验
     * @param string $payname
     * @return array
     */
    public function Check($payname)
    {
        $POST = $_POST;
        if (empty($POST['out_trade_no']) || empty($POST['sign'])) {
            return ["output" => "fail"];
        }
        $order = sql_get([
            "table" => "order",
            "where" => "order_no = :order_no",
            "bind"  => [
                ":order_no" => $POST['out_trade_no'],
            ],
        ]);
        if (!$order || !$order['payid']) {
            return ["output" => "fail"];
        }
        $payinfo = LCMS::form([
            "table" => "payment",
            "do"    => "get",
            "id"    => $order['payid'],
        ]);
        $config = array_merge([
            "sign_type" => "RSA2",
            "charset"   => "utf-8",
        ], $payinfo[$payname] ?: []);
        if (!AliVibePayApi::Verify($config, $POST)) {
            return ["output" => "fail"];
        }
        if (!$config['appid'] || $POST['app_id'] !== $config['appid']) {
            return ["output" => "fail"];
        }
        if ($POST['out_trade_no'] !== $order['order_no']) {
            return ["output" => "fail"];
        }
        if (!isset($POST['total_amount']) || abs((float) $POST['total_amount'] - (float) $order['pay']) > 0.001) {
            return ["output" => "fail"];
        }
        if (!in_array($POST['trade_status'], ["TRADE_SUCCESS", "TRADE_FINISHED"], true)) {
            return ["output" => "fail"];
        }
        if ($order['status'] == 1) {
            return ["output" => "success"];
        }
        return [
            "order"    => $order,
            "response" => $POST,
            "output"   => "success",
        ];
    }
}
