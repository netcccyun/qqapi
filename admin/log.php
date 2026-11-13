<?php
include("../includes/common.php");
$title='操作日志';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
  <div class="container" style="padding-top:70px;">
    <div class="col-sm-12 col-md-11 col-lg-10 center-block" style="float: none;">
<?php

$link='';
$bind=[];
$kw=isset($_GET['kw']) && is_string($_GET['kw']) ? trim($_GET['kw']) : '';
if(isset($_GET['my']) && $_GET['my']=='search' && $kw!=='') {
	$sql=" `uin`=:kw";
	$bind=[':kw'=>$kw];
	$numrows=$DB->getColumn("SELECT count(*) from qqapi_log WHERE{$sql}", $bind);
	$link='&my=search&kw='.urlencode($kw);
}else{
	$numrows=$DB->getColumn("SELECT count(*) from qqapi_log WHERE 1");
	$sql=" 1";
}

echo '<form action="log.php" method="GET" class="form-inline"><input type="hidden" name="my" value="search">
<div class="form-group">
  <label>搜索</label>
  <input type="text" class="form-control" name="kw" placeholder="QQ号码">
</div>
<button type="submit" class="btn btn-primary">搜索</button>
</form>';
?>
      <div class="table-responsive">
        <table class="table table-striped table-hover">
          <thead><tr><th>ID</th><th>操作类型</th><th>QQ号码</th><th>COOKIE类型</th><th>时间</th><th>结果</th></tr></thead>
          <tbody>
<?php
$pagesize=30;
$pages=(int)ceil(intval($numrows)/$pagesize);
$page=isset($_GET['page'])?max(1, intval($_GET['page'])):1;
$offset=$pagesize*($page - 1);

$rs=$DB->query("SELECT * FROM qqapi_log WHERE{$sql} order by id desc limit $offset,$pagesize", $bind ?: null);
while($rs && $res = $rs->fetch())
{
echo '<tr><td><b>'.$res['id'].'</b></td><td>'.htmlspecialchars($res['action'], ENT_QUOTES).'</td><td>'.htmlspecialchars($res['uin'], ENT_QUOTES).'</td><td>'.getLoginTypeName($res['type']).'</td><td>'.$res['time'].'</td><td>'.($res['status']==1?'<font color="green">成功</font>':'<a href="javascript:;" onclick="showreason('.htmlspecialchars(json_encode((string)$res['reason']), ENT_QUOTES).')"><font color="red">失败</font></a>').'</td></tr>';
}
?>
          </tbody>
        </table>
      </div>
<?php
echo'<ul class="pagination">';
$first=1;
$prev=$page-1;
$next=$page+1;
$last=$pages;
if ($page>1)
{
echo '<li><a href="log.php?page='.$first.$link.'">首页</a></li>';
echo '<li><a href="log.php?page='.$prev.$link.'">&laquo;</a></li>';
} else {
echo '<li class="disabled"><a>首页</a></li>';
echo '<li class="disabled"><a>&laquo;</a></li>';
}
$start=$page-10>1?$page-10:1;
$end=$page+10<$pages?$page+10:$pages;
for ($i=$start;$i<$page;$i++)
echo '<li><a href="log.php?page='.$i.$link.'">'.$i .'</a></li>';
echo '<li class="disabled"><a>'.$page.'</a></li>';
for ($i=$page+1;$i<=$end;$i++)
echo '<li><a href="log.php?page='.$i.$link.'">'.$i .'</a></li>';
echo '';
if ($page<$pages)
{
echo '<li><a href="log.php?page='.$next.$link.'">&raquo;</a></li>';
echo '<li><a href="log.php?page='.$last.$link.'">尾页</a></li>';
} else {
echo '<li class="disabled"><a>&raquo;</a></li>';
echo '<li class="disabled"><a>尾页</a></li>';
}
echo'</ul>';
#分页
?>
    </div>
  </div>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.min.js"></script>
<script>
function showreason(content){
	layer.alert($('<div/>').text(content).html(), {title:'查看失败原因', shadeClose: true})
}
</script>