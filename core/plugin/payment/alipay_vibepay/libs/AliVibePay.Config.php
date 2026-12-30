<?php
require_once "AliVibePay.Api.php";
require_once "AliVibePay.Order.php";
require_once "AliVibePay.Notify.php";
class AliVibePayConfig
{
    public $get = [];
    public function __construct($config = [])
    {
        $this->get = array_merge([
            "sign_type" => "RSA2",
            "charset"   => "utf-8",
            "format"    => "json",
            "timestamp" => (new DateTime("now", new DateTimeZone("Asia/Shanghai")))->format("Y-m-d H:i:s"),
            "version"   => "1.0",
        ], $config, [
            "gatewayurl" => $config['gatewayurl'] == 1 ? "https://openapi-sandbox.dl.alipaydev.com/gateway.do" : "https://openapi.alipay.com/gateway.do",
        ]);
    }
}
