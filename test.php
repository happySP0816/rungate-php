<?php
/*        preg_match_all('/\d+/', 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME', $matches);
        var_dump($matches);
        echo $matches[0];*/
    preg_match_all('!\d+!', 'ZR_Assembly.Andon.ZONEC.ANDONS.ANDON19REDTIME', $matches);
    //print_r($matches);

//echo $matches[0][0];

$only_digits = preg_replace('/\D+/', '', 'ZR_Assembly.Andon.zdstoptime26');
echo $only_digits;
