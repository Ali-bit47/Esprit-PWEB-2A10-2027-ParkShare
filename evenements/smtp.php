<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli' && !defined('PARKSHARE_TEST_MAIL')) exit;

function gmailAccount(): ?array {
    static $account;
    if (isset($account)) return $account ?: null;
    $process=proc_open(['C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe','-NoProfile','-ExecutionPolicy','RemoteSigned','-NonInteractive','-File',__DIR__.'/gmail.ps1','-Read'],
        [1=>['pipe','w']],$pipes);
    if (!$process) return null;
    $data=json_decode(stream_get_contents($pipes[1]),true);
    fclose($pipes[1]);
    $account=proc_close($process)===0 && filter_var($data['email']??'',FILTER_VALIDATE_EMAIL) && !empty($data['password']) ? $data : [];
    return $account ?: null;
}

function smtpMessage(array $letter,string $key,string $from): string {
    $to=$letter['to'][0];
    if (!filter_var($from,FILTER_VALIDATE_EMAIL) || !filter_var($to,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Invalid address');
    // Un en-tête encodé tient sur 75 caractères : un objet long est coupé entre deux lettres, jamais au milieu d’un accent.
    $sujet=[];
    for ($reste=trim(preg_replace('/[\s\p{C}]+/u',' ',$letter['subject'])); $reste!==''; $reste=substr($reste,strlen($bout))) {
        $bout=mb_strcut($reste,0,36,'UTF-8');
        $sujet[]='=?UTF-8?B?'.base64_encode($bout).'?=';
    }
    $partie=static fn(string $type,string $contenu,string $plus=''): string =>
        "Content-Type: $type\r\n{$plus}Content-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($contenu));
    $groupe=static function(string $genre,array $parties) use($key): string {
        $limite="ps-$genre-".substr($key,0,24);
        return "Content-Type: multipart/$genre; boundary=\"$limite\"\r\n\r\n--$limite\r\n".implode("--$limite\r\n",$parties)."--$limite--\r\n";
    };
    // Du plus simple au plus riche : une messagerie sans HTML affiche la version texte.
    $corps=$groupe('alternative',[$partie('text/plain; charset=UTF-8',$letter['text']),$partie('text/html; charset=UTF-8',$letter['html'])]);
    if (!empty($letter['agenda'])) $corps=$groupe('mixed',[$corps,
        $partie('text/calendar; charset=UTF-8; name="evenement.ics"',$letter['agenda'],"Content-Disposition: attachment; filename=\"evenement.ics\"\r\n")]);
    return implode("\r\n",[
        'From: ParkShare <'.$from.'>', 'To: <'.$to.'>', 'Date: '.date(DATE_RFC2822),
        'Message-ID: <'.$key.'@'.explode('@',$from)[1].'>',
        'Subject: '.implode("\r\n ",$sujet), 'Auto-Submitted: auto-generated', 'MIME-Version: 1.0', $corps
    ]);
}

function envoyerLettre(array $letter,string $key): bool {
    $account=gmailAccount();
    if (!$account) { error_log('Connect Gmail using gmail.ps1'); return false; }
    $from=$account['email'];
    $body=smtpMessage($letter,$key,$from);
    $position=0;
    $ch=curl_init('smtp://smtp.gmail.com:587');
    curl_setopt_array($ch,[
        CURLOPT_USE_SSL=>CURLUSESSL_ALL,CURLOPT_USERNAME=>$from,
        CURLOPT_PASSWORD=>$account['password'],CURLOPT_LOGIN_OPTIONS=>'AUTH=PLAIN',
        CURLOPT_MAIL_FROM=>'<'.$from.'>',CURLOPT_MAIL_RCPT=>['<'.$letter['to'][0].'>'],
        // Windows cannot pass php://memory to CURLOPT_INFILE: the message would be sent empty.
        CURLOPT_UPLOAD=>true,CURLOPT_INFILESIZE=>strlen($body),
        CURLOPT_READFUNCTION=>static function($ch,$fp,int $taille) use ($body,&$position): string {
            $morceau=substr($body,$position,$taille);
            $position+=strlen($morceau);
            return $morceau;
        },
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30
    ]);
    $ok=curl_exec($ch)!==false && curl_getinfo($ch,CURLINFO_RESPONSE_CODE)===250;
    if (!$ok) error_log('Gmail SMTP error '.curl_errno($ch).' status '.curl_getinfo($ch,CURLINFO_RESPONSE_CODE));
    return $ok;
}




