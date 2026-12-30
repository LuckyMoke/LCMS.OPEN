<?php
class AliVibePayApi
{
    /**
     * @description: 数据签名
     * @param array $config
     * @param array $input
     * @return array
     */
    public static function Sign($config, $input = [])
    {
        if (!$config['privatekey']) {
            LCMS::X(401, "缺少证书信息");
        }
        $privateKey = self::PrivateKey($config['privatekey']);
        $params     = $input;
        unset($params['sign']);
        $sign = "";
        if (!@openssl_sign(self::ToUrlParams($params), $sign, $privateKey, OPENSSL_ALGO_SHA256)) {
            LCMS::X(401, "签名失败，请检查应用私钥");
        }
        $input['sign'] = base64_encode($sign);
        return $input;
    }
    /**
     * @description: 签名验证
     * @param array $config
     * @param array $input
     * @return bool
     */
    public static function Verify($config, $input = [])
    {
        if (!$config['publickey'] || !$input['sign']) {
            return false;
        }
        $sign     = base64_decode($input['sign']);
        $signType = $input['sign_type'] ?: "RSA2";
        unset($input['sign'], $input['sign_type']);
        $publicKey = self::PublicKey($config['publickey']);
        $algo      = $signType === "RSA2" ? OPENSSL_ALGO_SHA256 : OPENSSL_ALGO_SHA1;
        return (bool) @openssl_verify(self::ToUrlParams($input), $sign, $publicKey, $algo);
    }
    /**
     * @description: 待签名参数转字符串
     * @param array $input
     * @return string
     */
    public static function ToUrlParams($input = [])
    {
        ksort($input);
        $arr = [];
        foreach ($input as $key => $val) {
            if (is_array($val)) {
                $val = json_encode($val, JSON_UNESCAPED_UNICODE);
            }
            if (!self::checkEmpty($val) && substr($val, 0, 1) != "@") {
                $arr[] = "{$key}={$val}";
            }
        }
        return implode("&", $arr);
    }
    /**
     * @description: 判断参数是否为空
     * @param string $str
     * @return bool
     */
    public static function checkEmpty($str)
    {
        if (!isset($str) || $str === null || trim($str) === "") {
            return true;
        }
        return false;
    }
    /**
     * @description: 格式化应用私钥
     * @param string $key
     * @return string
     */
    private static function PrivateKey($key)
    {
        $key = trim($key);
        if (strpos($key, "-----BEGIN") !== false) {
            return $key;
        }
        $key = preg_replace('/\s+/', '', $key);
        foreach (["PRIVATE KEY", "RSA PRIVATE KEY"] as $type) {
            $pem = "-----BEGIN {$type}-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END {$type}-----";
            if (@openssl_pkey_get_private($pem)) {
                return $pem;
            }
        }
        return "-----BEGIN PRIVATE KEY-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END PRIVATE KEY-----";
    }
    /**
     * @description: 格式化支付宝公钥
     * @param string $key
     * @return string
     */
    private static function PublicKey($key)
    {
        $key = trim($key);
        if (strpos($key, "-----BEGIN") !== false) {
            return $key;
        }
        $key = preg_replace('/\s+/', '', $key);
        return "-----BEGIN PUBLIC KEY-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END PUBLIC KEY-----";
    }
}
