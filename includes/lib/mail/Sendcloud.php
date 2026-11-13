<?php
namespace lib\mail;

class Sendcloud {
	private $apiUser;
	private $apiKey;

	function __construct($apiUser, $apiKey){
        $this->apiUser = $apiUser;
        $this->apiKey = $apiKey;
    }
	public function send($to, $sub, $msg, $from, $from_name){
		if(empty($this->apiUser)||empty($this->apiKey))return false;
		$url='http://api.sendcloud.net/apiv2/mail/send';
		$data=array(
			'apiUser' => $this->apiUser,
			'apiKey' => $this->apiKey,
			'from' => $from,
			'fromName' => $from_name,
			'to' => $to,
			'subject' => $sub,
			'html' => $msg);
		$ch=curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
		$json=curl_exec($ch);
		curl_close($ch);
		$arr=json_decode($json,true);
		if(isset($arr['statusCode']) && $arr['statusCode']==200){
			return true;
		}elseif(isset($arr['message'])){
			//PHP8下implode()传入非数组会抛出TypeError
			return is_array($arr['message']) ? implode("\n",$arr['message']) : strval($arr['message']);
		}else{
			return '发送失败，接口请求失败';
		}
	}
}
