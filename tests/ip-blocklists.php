<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);

namespace OCP {
    interface IConfig { public function getAppValue(string $app, string $key, string $default = ''): string; public function setAppValue(string $app, string $key, string $value): void; }
    interface ICacheFactory { public function createLocal(string $prefix): object; }
    interface IGroupManager { public function get(string $name): object; }
    interface IL10N { public function t(string $text, array $parameters = []): string; }
    class Util { public static function getDefaultEmailAddress(string $name): string { return 'no-reply@example.invalid'; } }
}
namespace OCP\Lock { interface ILockingProvider { public const LOCK_EXCLUSIVE=2; public function acquireLock(string $path, int $type): void; public function releaseLock(string $path, int $type): void; } }
namespace OCP\Http\Client { interface IClientService { public function newClient(): object; } }
namespace OCP\Mail { interface IMailer { public function createMessage(): object; public function send(object $message): array; } }
namespace OCP\Files { class NotFoundException extends \Exception {} interface IAppData { public function getFolder(string $name): \OCP\Files\SimpleFS\ISimpleFolder; public function newFolder(string $name): \OCP\Files\SimpleFS\ISimpleFolder; } }
namespace OCP\Files\SimpleFS { interface ISimpleFolder { public function getFile(string $name): object; public function newFile(string $name, mixed $content = null): object; public function getDirectoryListing(): array; } }
namespace Psr\Log { interface LoggerInterface { public function warning(string $message, array $context=[]): void; } }
namespace OCA\VereinsfliegerLogin\Service {
    class RuntimeConfig { public array $data=[]; public function get(string $key,string $default='{}'): string{return $this->data[$key]??$default;}public function set(string $key,string $value): void{$this->data[$key]=$value;} }
    function dns_get_record(string $host, int $type): array {
        if ($host !== 'rebind.invalid') { throw new \RuntimeException('Unexpected external DNS in isolated test'); }
        return $type === DNS_A ? ($GLOBALS['vf_test_dns'] ?? []) : ($GLOBALS['vf_test_dns6'] ?? []);
    }
}
namespace {
    use OCA\VereinsfliegerLogin\Service\{IpNetworks, IpBlocklistSettings, IpListDownloader, IpBlocklists, IpBlocklistMail};
    foreach (['ValidationException','IpNetworks','IpBlocklistSettings','IpListDownloader','IpBlocklistMail','IpBlocklists'] as $name) { require __DIR__.'/../vereinsflieger_login/lib/Service/'.$name.'.php'; }
    $count=0;
    function check(bool $ok, string $label): void { global $count; if (!$ok) { throw new \RuntimeException($label); } ++$count; echo "PASS $label\n"; }
    function rejects(callable $fn, string $label): void { try { $fn(); } catch (\Throwable) { check(true,$label); return; } throw new \RuntimeException($label); }
    $index=IpNetworks::parse("# comment\n203.159.90.184/24\n2001:db8:abcd::9/48\n192.0.2.1\n::ffff:198.51.100.20\n");
    check(IpNetworks::match($index,'203.159.90.1')==='203.159.90.0/24','IPv4 host in containing /24 matches canonical network');
    check(IpNetworks::match($index,'203.159.91.1')===null,'adjacent IPv4 subnet does not match');
    check(IpNetworks::match($index,'2001:db8:abcd:ffff::dead')==='2001:db8:abcd::/48','IPv6 containing prefix matches');
    check(IpNetworks::match($index,'2001:db8:abce::')===null,'adjacent IPv6 subnet does not match');
    check(IpNetworks::match($index,'::ffff:203.159.90.184')==='203.159.90.0/24','IPv4-mapped incoming IPv6 cannot bypass IPv4 rule');
    check(IpNetworks::match($index,'198.51.100.20')==='198.51.100.20/32','mapped IPv6 list entry normalized');
    check(IpNetworks::count(IpNetworks::parse("192.0.2.0/24\n192.0.2.99/24"))===1,'duplicate subnets deduplicate');
    foreach (['0.0.0.0/0'=>'8.8.8.8','::/0'=>'2001:4860:4860::8888','192.0.2.128/25'=>'192.0.2.255','2001:db8::/127'=>'2001:db8::1'] as $net=>$ip) { check(IpNetworks::match(IpNetworks::parse($net),$ip)!==null,'boundary '.$net); }
    foreach (['<script>alert(1)</script>','<?php system("x"); ?>','192.0.2.1;id','example.org','192.0.2.1/33','::/129',"192.0.2.1\0",'::ffff:192.0.2.0/80','1.1.1.1/01',"1.1.1.1\n<html>"] as $bad) { rejects(fn()=>IpNetworks::parse($bad),'reject executable or malformed list: '.bin2hex(substr($bad,0,12))); }
    rejects(fn()=>IpNetworks::parse(str_repeat('x',IpNetworks::MAX_BYTES+1)),'list byte limit enforced');
    rejects(fn()=>IpNetworks::parse("1.1.1.1\n2.2.2.2",1),'entry limit enforced');
    $config=new \OCA\VereinsfliegerLogin\Service\RuntimeConfig();
    $locks=new class implements \OCP\Lock\ILockingProvider { public bool $locked=false; public function acquireLock(string $p,int $t): void { if($this->locked)throw new \RuntimeException('busy');$this->locked=true; } public function releaseLock(string $p,int $t): void { $this->locked=false; } };
    $settings=new IpBlocklistSettings($config,$locks);
    check($settings->read()['enabled']===false && $settings->read()['mailAfterFailures']===3,'default disabled, threshold three');
    check($settings->read()['scope']==='sso','Vereinsflieger-only scope is the default');
    check(IpNetworks::counts($index)===['ipv4'=>3,'ipv6'=>1],'family counters distinguish canonical IPv4 and IPv6 entries');
    foreach (['http://example.org/list','https://u:p@example.org/list','https://example.org/#x','https://example.org:8443/list',"https://example.org/\nlist"] as $bad) { rejects(fn()=>IpBlocklistSettings::url($bad),'unsafe URL rejected'); }
    $http=new class implements \OCP\Http\Client\IClientService {
        public string $body="203.159.90.0/24\n2001:db8::/32"; public int $status=200; public int $calls=0; public array $options=[];
        public function newClient(): object { return $this; }
        public function get(string $url,array $options): object {
            ++$this->calls;$this->options=$options;
            $options['on_headers'](new class { public function getHeaderLine(string $key): string { return '0'; } });
            $options['progress'](strlen($this->body),strlen($this->body));
            fwrite($options['sink'],$this->body);$status=$this->status;
            return new class($status) { public function __construct(private int $s){} public function getStatusCode(): int { return $this->s; } };
        }
    };
    $downloader=new IpListDownloader($http);
    foreach (['https://127.0.0.1/list','https://192.168.23.5/list','https://[::1]/list','https://[::ffff:127.0.0.1]/list','https://169.254.169.254/latest/meta-data','https://100.65.126.200/list'] as $url) { rejects(fn()=>$downloader->download($url),'internal/reserved DNS target denied'); }
    check($http->calls===0,'SSRF rejection happens before HTTP request');
    $GLOBALS['vf_test_dns']=[['ip'=>'8.8.8.8']];
    $downloader->download('https://rebind.invalid/list');
    check($http->options['curl'][CURLOPT_RESOLVE]===['rebind.invalid:443:8.8.8.8'],'hostname pinned to validated DNS answer for actual transfer');
    check($http->options['proxy']==='' && $http->options['decode_content']===false,'forwarding proxy DNS bypass and decompression bombs disabled');
    check($http->options['timeout']===25 && $http->options['allow_redirects']===false && !isset($http->options['verify']),'finite timeout, no redirects and native certificate verification retained');
    $GLOBALS['vf_test_dns']=[['ip'=>'8.8.8.8'],['ip'=>'127.0.0.1']];$before=$http->calls;
    rejects(fn()=>$downloader->download('https://rebind.invalid/list'),'mixed public/private DNS answer rejected');
    check($http->calls===$before,'mixed DNS answers rejected before HTTP');
    $GLOBALS['vf_test_dns']=[['ip'=>'8.8.8.8']];$GLOBALS['vf_test_dns6']=[['ipv6'=>'fd00::1']];
    rejects(fn()=>$downloader->download('https://rebind.invalid/list'),'private IPv6 DNS answer rejected even with public IPv4');
    $GLOBALS['vf_test_dns6']=[];
    $http->body=str_repeat('x',IpNetworks::MAX_BYTES+1);
    rejects(fn()=>$downloader->download('https://1.1.1.1/list'),'oversized transfer aborted before parsing');
    $http->body="203.159.90.0/24\n2001:db8::/32";
    $folder=new class implements \OCP\Files\SimpleFS\ISimpleFolder {
        public array $files=[]; public bool $fail=false;
        public function newFile(string $n,mixed $content=null): object { if($this->fail)throw new \RuntimeException('disk full');return $this->files[$n]=new class($n,$content) { public function __construct(private string $name,private string $text){} public function getContent(): string { return $this->text; } public function getName(): string { return $this->name; } public function getMTime(): int { return time(); } }; }
        public function getFile(string $n): object { return $this->files[$n]; } public function getDirectoryListing(): array { return array_values($this->files); }
    };
    $appData=new class($folder) implements \OCP\Files\IAppData { public function __construct(private object $folder){} public function getFolder(string $n): \OCP\Files\SimpleFS\ISimpleFolder { return $this->folder; } public function newFolder(string $n): \OCP\Files\SimpleFS\ISimpleFolder { return $this->folder; } };
    $cache=new class implements \OCP\ICacheFactory { public function createLocal(string $p): object { return new class { public function get(string $k): mixed { return null; } public function set(string $k,mixed $v,int $ttl): void {} }; } };
    $mailer=new class implements \OCP\Mail\IMailer { public int $sent=0; public bool $fail=false; public function createMessage(): object { return new class { public function __call(string $m,array $a): void {} }; } public function send(object $m): array { if($this->fail)throw new \RuntimeException('SMTP'); ++$this->sent;return []; } };
    $groups=new class implements \OCP\IGroupManager { public function get(string $name): object { return new class { public function getUsers(): array { return [new class { public function getUID(): string { return 'admin'; } public function isEnabled(): bool { return true; } public function getEMailAddress(): string { return 'admin@example.invalid'; } public function getDisplayName(): string { return 'Admin'; } }]; } }; } };
    $l10n=new class implements \OCP\IL10N { public function t(string $text,array $params=[]): string { return vsprintf($text,$params); } };
    $mail=new IpBlocklistMail($mailer,$groups,$l10n);
    $logger=new class implements \Psr\Log\LoggerInterface { public function warning(string $m,array $c=[]): void {} };
    $lists=new IpBlocklists($settings,$config,$appData,$cache,$downloader,$mail,$logger);
    $input=['enabled'=>true,'scope'=>'all','allow'=>'203.159.90.9','deny'=>'198.51.100.0/24','notifyAdmins'=>true,'mailAfterFailures'=>3,'sources'=>[['url'=>'https://1.1.1.1/list','intervalMinutes'=>120,'enabled'=>true]]];
    $settings->save($input);$id=$settings->read()['sources'][0]['id'];
    $lists->refresh($id,true);
    check($lists->status()['sources'][0]['status']['entries']===2,'successful source published with entry count');
    check($lists->status()['sources'][0]['status']['ipv4']===1 && $lists->status()['sources'][0]['status']['ipv6']===1,'source family counts persisted');
    check($lists->status()['totals']===['ipv4'=>1,'ipv6'=>1,'entries'=>2],'aggregate counters sum configured list entries');
    $badInput=$input;$badInput['sources'][0]['intervalMinutes']=125;
    rejects(fn()=>$settings->save($badInput),'nonpreset refresh interval rejected');
    check($http->options['allow_redirects']===false && isset($http->options['curl'][CURLOPT_RESOLVE]) && !isset($http->options['stream']),'redirects disabled and cURL DNS pin used with nonstreaming handler');
    check($lists->test('203.159.90.184')['network']==='203.159.90.0/24','downloaded CIDR match returns network');
    check($lists->test('203.159.90.9')['reason']==='whitelist' && !$lists->blocked('203.159.90.9'),'whitelist overrides downloaded list');
    check($lists->test('198.51.100.99')['reason']==='manual','manual deny subnet matches');
    $input['allow']='198.51.100.99';$settings->save($input);
    check(!$lists->blocked('198.51.100.99'),'whitelist overrides manual block');
    $before=$http->calls;$lists->refresh();check($http->calls===$before,'two-hour interval prevents early automatic download');
    $http->status=302;
    for($i=1;$i<=2;++$i){$lists->refresh($id,true);check($mailer->sent===0,'no mail before third failure');}
    $lists->refresh($id,true);check($mailer->sent===1,'mail at third consecutive failure');
    $lists->refresh($id,true);check($mailer->sent===1,'no repeated mail during same failure episode');
    check($lists->blocked('203.159.90.184'),'redirect/download failure retains last valid snapshot');
    $http->status=200;$http->body='<html>not a list</html>';$lists->refresh($id,true);
    check($lists->blocked('203.159.90.184'),'invalid content cannot replace last valid list');
    $http->body='203.159.91.0/24';$lists->refresh($id,true);
    check(!$lists->blocked('203.159.90.184') && $lists->blocked('203.159.91.42'),'successful new snapshot replaces old data');
    check($lists->status()['sources'][0]['status']['failures']===0,'successful download resets failure episode');
    $folder->fail=true;$http->body='203.159.92.0/24';$lists->refresh($id,true);$folder->fail=false;
    check($lists->blocked('203.159.91.42'),'storage failure cannot publish incomplete replacement');
    $http->status=500;$mailer->fail=true;
    $lists->refresh($id,true);$lists->refresh($id,true);
    check($lists->status()['sources'][0]['status']['mailError']===true,'SMTP failure recorded separately');
    $mailer->fail=false;$lists->refresh($id,true);check($mailer->sent===2,'failed SMTP retried without resetting download counter');
    $input['scope']='sso';$settings->save($input);
    check(!$lists->blocked('203.159.91.42') && $lists->blocked('203.159.91.42','sso'),'scope isolates native authentication from SSO-only protection');
    $input['enabled']=false;$settings->save($input);
    check(!$lists->blocked('203.159.91.42','sso') && $lists->test('203.159.91.42')['blocked'],'test works with protection disabled');
    $input['sources'][0]['url']='https://1.0.0.1/list';$settings->save($input);
    check(!$lists->test('203.159.91.42')['blocked'],'changed URL cannot inherit previous URL snapshot');
    check(!$locks->locked,'lock released after success and all failure paths');
    echo "$count IP blocklist security and behavior checks passed. No external downloads or real mail.\n";
}
