<?php
// 错误写法：require '../config.php';
// 正确写法：
require_once '../config.php';

function aliOcr($image_url){
    global $config;
    $accessKeyId = $config['ali_key'];
    $accessSecret = $config['ali_secret'];
    if(empty($accessKeyId) || empty($accessSecret)) return '未配置阿里云密钥';

    $url = 'https://ocr-api.cn-hangzhou.aliyuncs.com/';
    $params = [
        'Action' => 'RecognizeGeneralText',
        'Format' => 'JSON',
        'ImageURL' => $image_url,
        'Version' => '2021-07-07',
        'AccessKeyId' => $accessKeyId,
        'SignatureMethod' => 'HMAC-SHA1',
        'Timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        'SignatureVersion' => '1.0',
        'SignatureNonce' => uniqid()
    ];

    $sign_str = "POST&%2F&".rawurlencode(http_build_query($params));
    $signature = base64_encode(hash_hmac('sha1', $sign_str, $accessSecret.'&', true));
    $params['Signature'] = $signature;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($result,true);
    return $data['Data']['Regions'] ?? [];
}
?>