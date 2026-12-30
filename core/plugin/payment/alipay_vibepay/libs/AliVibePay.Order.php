<?php
class AliVibePayOrder
{
    public $api, $cfg, $order;
    /**
     * @description: 接口初始化
     * @param array $init
     * @return {*}
     */
    public function __construct($init)
    {
        $this->api   = $init['config']['gatewayurl'];
        $this->cfg   = $init['config'];
        $this->order = $init['order'];
    }
    /**
     * @description: 网页支付下单
     * @param {*}
     * @return array
     */
    public function Page()
    {
        $input = $this->Params("alipay.trade.page.pay", [
            "out_trade_no" => $this->order['order_no'],
            "total_amount" => $this->Amount(),
            "subject"      => $this->Subject(),
            "product_code" => "FAST_INSTANT_TRADE_PAY",
        ]);
        if (preg_match('/^https?:\/\//i', $this->order['return_url'] ?: "")) {
            $input['return_url'] = $this->order['return_url'];
        }
        $input = AliVibePayApi::Sign($this->cfg, $input);
        $data  = [];
        foreach ($input as $key => $val) {
            $data[$key] = htmlspecialchars((string) $val, ENT_QUOTES, "UTF-8");
        }
        return [
            "url"  => $this->api,
            "data" => $data,
        ];
    }
    /**
     * @description: 查询订单状态
     * @param {*}
     * @return array
     */
    public function Query()
    {
        return $this->Execute("alipay.trade.query", [
            "out_trade_no" => $this->order['order_no'],
        ]);
    }
    /**
     * @description: 退款
     * @param {*}
     * @return array
     */
    public function Refund()
    {
        return $this->Execute("alipay.trade.refund", [
            "out_trade_no"   => $this->order['order_no'],
            "refund_amount"  => $this->Amount(),
            "out_request_no" => "RF" . $this->order['order_no'],
            "refund_reason"  => "订单退款",
        ]);
    }
    /**
     * @description: 执行接口请求
     * @param string $method
     * @param array $biz
     * @return array
     */
    private function Execute($method, $biz = [])
    {
        $input  = $this->Params($method, $biz);
        $input  = AliVibePayApi::Sign($this->cfg, $input);
        $result = json_decode(HTTP::request([
            "type"    => "POST",
            "url"     => $this->api,
            "data"    => $input,
            "build"   => true,
            "headers" => [
                "Content-Type" => "application/x-www-form-urlencoded; charset=UTF-8",
            ],
        ]), true);
        $key = str_replace(".", "_", $method) . "_response";
        if (is_array($result) && isset($result[$key])) {
            return $result[$key];
        }
        return [
            "code" => 0,
            "msg"  => "支付宝请求失败",
        ];
    }
    /**
     * @description: 组装公共请求参数
     * @param string $method
     * @param array $biz
     * @return array
     */
    private function Params($method, $biz = [])
    {
        return [
            "method"      => $method,
            "app_id"      => $this->cfg['appid'],
            "format"      => $this->cfg['format'],
            "charset"     => $this->cfg['charset'],
            "sign_type"   => $this->cfg['sign_type'],
            "timestamp"   => $this->cfg['timestamp'],
            "version"     => $this->cfg['version'],
            "notify_url"  => $this->cfg['notify_url'],
            "biz_content" => json_encode($biz, JSON_UNESCAPED_UNICODE),
        ];
    }
    /**
     * @description: 格式化订单金额
     * @param {*}
     * @return string
     */
    private function Amount()
    {
        return number_format((float) $this->order['pay'], 2, ".", "");
    }
    /**
     * @description: 格式化订单标题
     * @param {*}
     * @return string
     */
    private function Subject()
    {
        $subject = trim(preg_replace('/[\/=&<>#%\'"{}]+/u', " ", (string) $this->order['body']));
        $subject = trim(preg_replace('/\s+/u', " ", $subject));
        if ($subject === "") {
            $subject = "订单支付";
        }
        return mb_substr($subject, 0, 256, "UTF-8");
    }
}
