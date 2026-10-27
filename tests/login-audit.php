<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace OCP {
    interface IConfig { public function getAppValue(string $app,string $key,string $default=''): string; public function setAppValue(string $app,string $key,string $value): void; }
}
namespace Psr\Log { interface LoggerInterface { public function log(string $level,string $message,array $context=[]): void; public function warning(string $message,array $context=[]): void; } }
namespace {
    use OCA\VereinsfliegerLogin\Service\LoginAudit;
    require __DIR__.'/counter_support.php';
    require __DIR__.'/../vereinsflieger_login/lib/Service/ValidationException.php';
    require __DIR__.'/../vereinsflieger_login/lib/Service/LoginAudit.php';
    require __DIR__.'/../vereinsflieger_login/lib/Service/RuntimeConfig.php';
    $count=0;
    function check(bool $ok,string $label): void { global $count;if(!$ok)throw new \RuntimeException($label);++$count;echo "PASS $label\n"; }
    $db=new SqlConnection();
    $db->pdo->exec('CREATE TABLE oc_vf_login_events (id INTEGER PRIMARY KEY AUTOINCREMENT, createdat INTEGER NOT NULL,severity TEXT,eventcode TEXT,channel TEXT,username TEXT,ipaddress TEXT,reason TEXT,source TEXT,network TEXT,detail TEXT)');
    $db->pdo->exec('CREATE TABLE oc_vf_login_runtime(runtimekey TEXT PRIMARY KEY,runtimevalue TEXT NOT NULL)');
    $config=new \OCA\VereinsfliegerLogin\Service\RuntimeConfig($db);
    $sharedFile=tempnam(sys_get_temp_dir(),'vf-runtime-');
    try {
        $one=new SqlConnection($sharedFile);$one->pdo->exec('CREATE TABLE oc_vf_login_runtime(runtimekey TEXT PRIMARY KEY,runtimevalue TEXT NOT NULL)');
        $two=new SqlConnection($sharedFile);$web=new \OCA\VereinsfliegerLogin\Service\RuntimeConfig($one);$cron=new \OCA\VereinsfliegerLogin\Service\RuntimeConfig($two);
        $web->set('ip_blocklists','web-value');check($cron->get('ip_blocklists')==='web-value','independent cron connection sees web setting');
        $cron->set('ip_blocklists','cron-value');check($web->get('ip_blocklists')==='cron-value','existing web store sees cron change without cache reset');
        $web->set('ip_blocklists','cron-value');check($cron->get('ip_blocklists')==='cron-value','repeated identical runtime writes stay valid');
        $large=str_repeat('x',150000);$cron->set('large',$large);check($web->get('large')===$large,'runtime storage preserves large bounded manual configurations');
    } finally { unset($web,$cron,$one,$two);unlink($sharedFile); }
    $logger=new class implements \Psr\Log\LoggerInterface { public array $events=[];public int $warnings=0;public function log(string $l,string $m,array $c=[]): void{$this->events[]=$c;}public function warning(string $m,array $c=[]): void{++$this->warnings;} };
    $audit=new LoginAudit($config,$db,$logger);
    $audit->record('login_refused','warning','one','192.0.2.1','credentials');
    check(count($logger->events)===1 && $audit->page()['items']===[],'disabled journal still logs natively and stores nothing');
    $audit->save(true,14);
    $audit->record('login_blocked','warning',"A\0lice\n",'192.0.2.9','source','sso',['source'=>'https://example.org/list.txt?token=DO_NOT_LOG#secret','network'=>'192.0.2.0/24']);
    $row=$audit->page()['items'][0];
    check($row['username']==='Alice','untrusted account control characters stripped');
    check($row['source']==='https://example.org/list.txt' && !str_contains(json_encode($logger->events),'DO_NOT_LOG'),'URL credentials/query/fragment excluded from both sinks');
    check($row['network']==='192.0.2.0/24' && $row['reason']==='source','blocked event retains source and containing network');
    check($audit->page(0,'Alice')['items'][0]['id']===$row['id'],'account search finds stored event');
    check($audit->page(0,'192.0.2.0/24')['items'][0]['id']===$row['id'],'network search finds stored event');
    check(count($audit->page(0,'','warning')['items'])===1,'severity filter excludes information events');
    check($audit->page(0,"' OR 1=1 --")['items']===[],'SQL search input stays literal');
    $audit->record('login_refused','warning','percent%_user','2001:db8::1','input_format');
    check(count($audit->page(0,'%_')['items'])===1,'LIKE wildcard characters match literally');
    check($audit->page(0,'unknown')['items']===[],'nonmatching search yields empty results');
    for($i=0;$i<30;++$i)$audit->record('login_refused','warning','paged-'.$i,'192.0.2.1','credentials');
    $first=$audit->page(0,'paged-');$second=$audit->page($first['nextBefore'],'paged-');
    check(count($first['items'])===25 && $first['hasMore'] && count($second['items'])===5 && !$second['hasMore'],'bounded cursor pagination includes every event once');
    check(array_intersect(array_column($first['items'],'id'),array_column($second['items'],'id'))===[],'adjacent cursor pages do not duplicate rows');
    $audit->save(false,14);$before=count($logger->events);$rows=(int)$db->pdo->query('SELECT COUNT(*) FROM oc_vf_login_events')->fetchColumn();
    $audit->record('session_error','error','fixture','192.0.2.1','session_token');
    check(count($logger->events)===$before+1 && (int)$db->pdo->query('SELECT COUNT(*) FROM oc_vf_login_events')->fetchColumn()===$rows,'switching off retains rows and native logging but stops new journal records');
    $db->pdo->exec('UPDATE oc_vf_login_events SET createdat=1');
    check($audit->page()['items']===[],'expired events hidden even before pruning');$audit->prune();
    check((int)$db->pdo->query('SELECT COUNT(*) FROM oc_vf_login_events')->fetchColumn()===0,'retention removes expired events');
    try{$audit->save(true,999);throw new \LogicException('Accepted invalid retention');}catch(\OCA\VereinsfliegerLogin\Service\ValidationException){check(!$audit->settings()['enabled'],'invalid retention does not alter settings');}
    $audit->save(true,14);
    $db->pdo->beginTransaction();$insert=$db->pdo->prepare("INSERT INTO oc_vf_login_events (createdat,severity,eventcode,channel,username,ipaddress,reason,source,network,detail) VALUES (?,'info','fixture','system','','','','','','')");
    for($i=0;$i<LoginAudit::MAX_ROWS+2;++$i)$insert->execute([time()]);$db->pdo->commit();
    $audit->record('login_success','info','latest','192.0.2.1');
    check((int)$db->pdo->query('SELECT COUNT(*) FROM oc_vf_login_events')->fetchColumn()<=LoginAudit::MAX_ROWS,'journal row cap enforced even when burst exceeds capacity');
    check($audit->page()['items'][0]['username']==='latest','row cap retains newest event');
    $db->pdo->exec('DROP TABLE oc_vf_login_events');$before=count($logger->events);
    $audit->record('login_refused','warning','fixture','192.0.2.1');$audit->record('login_refused','warning','fixture','192.0.2.1');
    check(count($logger->events)===$before+2 && $logger->warnings===1,'journal storage outage never disables native logging and reports once per request');
    echo "$count app journal checks passed. No external services.\n";
}
