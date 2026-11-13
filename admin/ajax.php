<?php
include("../includes/common.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;

if(!checkRefererHost())exit('{"code":403}');

@header('Content-Type: application/json; charset=UTF-8');

switch($act){
case 'set':
	if(isset($_POST['opentype'])){
		$_POST['opentype'] = is_array($_POST['opentype']) ? implode(',',$_POST['opentype']) : strval($_POST['opentype']);
	}
	$deny_keys = ['admin_user', 'admin_pwd', 'syskey', 'version'];
	foreach($_POST as $k=>$v){
		if(in_array($k, $deny_keys, true) || !preg_match('/^[a-zA-Z0-9_]{1,32}$/', $k) || is_array($v)) continue;
		saveSetting($k, $v);
	}
	exit('{"code":0,"msg":"succ"}');
break;

case 'getUinList':
	$login = new \lib\QQLogin();
	$result = $login->uinList();
	if($result){
		exit(json_encode(['code'=>0, 'data'=>$result]));
	}else{
		exit(json_encode(['code'=>-1, 'msg'=>'未获取到已登录的QQ列表']));
	}
break;
case 'addAccount':
	$uin = isset($_POST['uin']) && is_string($_POST['uin']) ? trim($_POST['uin']) : '';
	if(!preg_match('/^[1-9]\d{4,11}$/', $uin))exit('{"code":-1,"msg":"QQ号码不能为空"}');
	if($DB->find('account', '*', ['uin'=>$uin])){
		exit('{"code":-1,"msg":"该QQ已经添加过了"}');
	}
	$login = new \lib\QQLogin();
	if($login->checkLogin($uin)){
		$nickname = (string)get_qqnick($uin);
		$aid = $DB->insert('account', ['uin'=>$uin, 'nickname'=>$nickname, 'addtime'=>'NOW()', 'status'=>'1']);
		if(!$aid) exit(json_encode(['code'=>-1, 'msg'=>'添加失败：'.$DB->error()]));
		$DB->insert('log', ['uin'=>$uin, 'type'=>'default', 'action'=>'添加账号', 'time'=>'NOW()']);
		exit(json_encode(['code'=>0, 'aid'=>$aid]));
	}else{
		exit(json_encode(['code'=>-1, 'msg'=>$login->errmsg]));
	}
break;
case 'updateAccount':
	$id = intval($_POST['id'] ?? 0);
	$row = $DB->find('account', '*', ['id'=>$id]);
	if(!$row)exit('{"code":-1,"msg":"QQ不存在"}');
	$login = new \lib\QQLogin();
	if($login->checkLogin($row['uin'])){
		$DB->update('account', ['status'=>'1'], ['id'=>$id]);
		$DB->insert('log', ['uin'=>$row['uin'], 'type'=>'default', 'action'=>'更新账号', 'time'=>'NOW()']);
		exit(json_encode(['code'=>0, 'uin'=>$row['uin']]));
	}else{
		exit(json_encode(['code'=>-1, 'msg'=>$login->errmsg]));
	}
break;
case 'delAccount':
	$id = intval($_POST['id'] ?? 0);
	$row = $DB->find('account', '*', ['id'=>$id]);
	if(!$row)exit('{"code":-1,"msg":"QQ不存在"}');
	$DB->delete('account', ['id'=>$id]);
	$DB->delete('cookie', ['aid'=>$id]);
	exit(json_encode(['code'=>0]));
break;

case 'updateCookie':
	$id = intval($_POST['id'] ?? 0);
	try{
		$cookie = \lib\Logic::updateCookie($id);
		exit(json_encode(['code'=>0, 'cookie'=>$cookie]));
	}catch(Throwable $e){
		exit(json_encode(['code'=>-1, 'msg'=>$e->getMessage()]));
	}
break;
case 'delCookie':
	$id = intval($_POST['id'] ?? 0);
	$row = $DB->find('cookie', '*', ['id'=>$id]);
	if(!$row)exit('{"code":-1,"msg":"COOKIE不存在"}');
	$DB->delete('cookie', ['id'=>$id]);
	exit(json_encode(['code'=>0]));
break;


default:
	exit('{"code":-4,"msg":"No Act"}');
break;
}