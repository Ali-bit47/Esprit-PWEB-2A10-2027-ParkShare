<?php
if(PHP_SAPI!=='cli') exit;
[$email,$pass]=array_pad(explode("\n",str_replace("\r","",stream_get_contents(STDIN))),2,'');
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!preg_match('/^[a-zA-Z0-9]{16}$/D',$pass))exit(2);
$c=curl_init('smtp://smtp.gmail.com:587');
curl_setopt_array($c,[CURLOPT_USE_SSL=>CURLUSESSL_ALL,CURLOPT_USERNAME=>$email,CURLOPT_PASSWORD=>$pass,CURLOPT_LOGIN_OPTIONS=>'AUTH=PLAIN',CURLOPT_CUSTOMREQUEST=>'NOOP',CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12]);
$ok=curl_exec($c)!==false && curl_getinfo($c,CURLINFO_RESPONSE_CODE)===250;
exit($ok?0:(curl_errno($c)===67?3:4));
