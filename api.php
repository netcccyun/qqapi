<?php
include("./includes/common.php");
define('IS_CRON', true);
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;

@header('Content-Type: application/json; charset=UTF-8');

//调用方IP白名单
if(!empty($conf['white_list'])){
	$white_list = array_filter(array_map('trim', explode('|', $conf['white_list'])));
	if(!empty($white_list) && !in_array($clientip, $white_list, true)){
		exit(json_encode(['code'=>-1, 'msg'=>'IP地址 '.$clientip.' 不在白名单内']));
	}
}

$opentype = explode(',', $conf['opentype'] ?? '');
$key = isset($_POST['key'])?$_POST['key']:($_GET['key'] ?? '');
$key = is_string($key) ? trim($key) : '';
if($key === '') exit('{"code":-1,"msg":"No key"}');

function api_param($name){
	return (isset($_POST[$name]) && is_scalar($_POST[$name])) ? trim((string)$_POST[$name]) : null;
}
function api_check_key($key, $name){
	global $conf;
	if(empty($conf[$name]) || !hash_equals((string)$conf[$name], $key)) exit('{"code":-1,"msg":"密钥错误"}');
}
function api_error($msg){
	exit(json_encode(['code'=>-1, 'msg'=>$msg]));
}
function api_uin($required = true){
	$uin = api_param('uin');
	if($uin === null || $uin === ''){
		if($required) exit('{"code":-1,"msg":"No uin"}');
		return null;
	}
	if(!preg_match('/^[1-9]\d{4,11}$/', $uin)) exit('{"code":-1,"msg":"QQ号码格式不正确"}');
	return $uin;
}

switch($act){
case 'getcookie': //获取指定COOKIE
	$type = api_param('type');
	if(empty($type)) exit('{"code":-1,"msg":"No type"}');
	if(getLoginTypeName($type) === '') exit('{"code":-1,"msg":"不支持的COOKIE类型"}');
	$uin = api_uin(false);
	if(($conf['cookie_open'] ?? 0)!=1)exit('{"code":-1,"msg":"未开启获取COOKIE接口"}');
	api_check_key($key, 'cookie_key');
	if(!empty($uin)){
		$account = $DB->find('account', '*', ['uin'=>$uin]);
		if(!$account) exit('{"code":-1,"msg":"QQ不存在"}');
		if($account['status']!=1) exit('{"code":-1,"msg":"QQ状态不正常"}');
		$row = $DB->getRow("SELECT * FROM qqapi_cookie WHERE aid=:aid AND `type`=:type LIMIT 1", [':aid'=>$account['id'], ':type'=>$type]);
		if($row){
			if($row['status'] == 1 && (in_array($type, $opentype) || strtotime($row['addtime']) + 600 > time())){
				$cookie = $row['content'];
			}else{
				try{
					$cookie = \lib\Logic::updateCookie($row['id']);
				}catch(\Throwable $e){
					api_error($e->getMessage());
				}
			}
			$DB->update('cookie', ['usetime'=>'NOW()'], ['id'=>$row['id']]);
		}else{
			try{
				$cookie = \lib\Logic::addCookie($account['id'], $type);
			}catch(\Throwable $e){
				api_error($e->getMessage());
			}
		}
	}else{
		$row = $DB->getRow("SELECT A.uin,A.id aid,B.id,B.content,B.status,B.addtime FROM qqapi_account A LEFT JOIN qqapi_cookie B ON A.id=B.aid AND B.`type`=:type WHERE A.status=1 ORDER BY usetime ASC LIMIT 1", [':type'=>$type]);
		if(!$row) exit('{"code":-1,"msg":"暂无可用的QQ"}');
		$uin = $row['uin'];
		if($row['id']){
			if($row['status'] == 1 && (in_array($type, $opentype) || strtotime($row['addtime']) + 600 > time())){
				$cookie = $row['content'];
			}else{
				try{
					$cookie = \lib\Logic::updateCookie($row['id']);
				}catch(\Throwable $e){
					api_error($e->getMessage());
				}
			}
			$DB->update('cookie', ['usetime'=>'NOW()'], ['id'=>$row['id']]);
		}else{
			try{
				$cookie = \lib\Logic::addCookie($row['aid'], $type);
			}catch(\Throwable $e){
				api_error($e->getMessage());
			}
		}
	}
	exit(json_encode(['code'=>0, 'uin'=>$uin, 'type'=>$type, 'cookie'=>$cookie]));
break;
case 'getclientkey': //获取clientkey
	$uin = api_uin(false);
	if(($conf['cookie_open'] ?? 0)!=1)exit('{"code":-1,"msg":"未开启获取COOKIE接口"}');
	api_check_key($key, 'cookie_key');
	if(!empty($uin)){
		$account = $DB->find('account', '*', ['uin'=>$uin]);
		if(!$account) exit('{"code":-1,"msg":"QQ不存在"}');
		if($account['status']!=1) exit('{"code":-1,"msg":"QQ状态不正常"}');
	}else{
		$row = $DB->getRow("SELECT * FROM qqapi_account WHERE status=1 ORDER BY rand() LIMIT 1");
		if(!$row) exit('{"code":-1,"msg":"暂无可用的QQ"}');
		$uin = $row['uin'];
	}
	$qqlogin = new \lib\QQLogin();
	$clientkey = $qqlogin->getClientKey($uin);
	if($clientkey!==false){
		exit(json_encode(['code'=>0, 'uin'=>$uin, 'clientkey'=>$clientkey]));
	}else{
		exit(json_encode(['code'=>-1, 'msg'=>'clientkey获取失败']));
	}
break;
case 'getoauthcode': //获取QQ互联登录授权CODE
	$uin = api_uin(false);
	$client_id = api_param('client_id');
	if(empty($client_id)) exit('{"code":-1,"msg":"No client_id"}');
	$redirect_uri = api_param('redirect_uri');
	if(empty($redirect_uri)) exit('{"code":-1,"msg":"No redirect_uri"}');
	if(($conf['cookie_open'] ?? 0)!=1)exit('{"code":-1,"msg":"未开启获取COOKIE接口"}');
	api_check_key($key, 'cookie_key');
	if(!empty($uin)){
		$account = $DB->find('account', '*', ['uin'=>$uin]);
		if(!$account) exit('{"code":-1,"msg":"QQ不存在"}');
		if($account['status']!=1) exit('{"code":-1,"msg":"QQ状态不正常"}');
	}else{
		$row = $DB->getRow("SELECT * FROM qqapi_account WHERE status=1 ORDER BY rand() LIMIT 1");
		if(!$row) exit('{"code":-1,"msg":"暂无可用的QQ"}');
		$uin = $row['uin'];
	}
	$qqlogin = new \lib\QQLogin();
	$oauthcode = $qqlogin->login3rdapi($uin, $client_id, $redirect_uri);
	if($oauthcode!==false){
		exit(json_encode(['code'=>0, 'uin'=>$uin, 'oauthcode'=>$oauthcode]));
	}else{
		exit(json_encode(['code'=>-1, 'msg'=>$qqlogin->errmsg]));
	}
break;
case 'getshuoshuo': //获取说说列表
	$uin = api_uin();
	$page = max(1, intval($_POST['page'] ?? 1));
	api_check_key($key, 'apikey');
	$result = qqtool_call('qzone', 'getshuoshuo', [$uin, $page]);
	exit(json_encode($result));
break;
case 'getrizhi': //获取日志列表
	$uin = api_uin();
	$page = max(1, intval($_POST['page'] ?? 1));
	api_check_key($key, 'apikey');
	$result = qqtool_call('qzone', 'getrizhi', [$uin, $page]);
	exit(json_encode($result));
break;
case 'getvisitcount': //获取空间人气
	$uin = api_uin();
	api_check_key($key, 'apikey');
	$result = qqtool_call('qzone', 'getvisitcount', [$uin]);
	exit(json_encode($result));
break;
case 'getprivilege': //获取已开通权益
	$uin = api_uin();
	api_check_key($key, 'apikey');
	$result = qqtool_call('vip', 'getprivilege', [$uin]);
	exit(json_encode($result));
break;
case 'getqqlevel': //获取QQ等级
	$uin = api_uin();
	api_check_key($key, 'apikey');
	$result = qqtool_call('vip', 'getqqlevel', [$uin]);
	exit(json_encode($result));
break;
case 'getqqnick': //获取QQ昵称
	$uin = api_uin();
	api_check_key($key, 'apikey');
	$result = qqtool_call('qzone', 'getqqnick', [$uin]);
	exit(json_encode($result));
break;
case 'icpquery': //ICP备案查询
	$domain = api_param('domain');
	if(empty($domain)) exit('{"code":-1,"msg":"域名不能为空"}');
	api_check_key($key, 'apikey');
	$result = qqtool_call('qcloud', 'icpquery', [$domain]);
	exit(json_encode($result));
break;
case 'getmusic': //QQ音乐查询
	$id = api_param('id');
	$mid = api_param('mid');
	if(!$id && !$mid) exit('{"code":-1,"msg":"ID不能为空"}');
	api_check_key($key, 'apikey');
	$result = qqtool_call('music', 'getmusic', [$id, $mid]);
	exit(json_encode($result));
break;
default:
	exit('{"code":-4,"msg":"No Act"}');
break;
}