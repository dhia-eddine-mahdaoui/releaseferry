<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use Ferry\Contract;
use Ferry\Replay;
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
try {
    if($_SERVER['REQUEST_METHOD']==='GET'){
        $out=Replay::run(Contract::load(file_get_contents(dirname(__DIR__).'/examples/captures.json')));
    }elseif($_SERVER['REQUEST_METHOD']==='POST' && ($_SERVER['CONTENT_TYPE']??'')==='application/json'){
        $request=Contract::load(file_get_contents('php://input',false,null,0,2000001));
        foreach(['contract','baseline','candidate'] as $key){
            if(!(($request->$key??null) instanceof stdClass))throw new InvalidArgumentException("Missing $key object.");
        }
        $out=Contract::compare($request->contract,$request->baseline,$request->candidate);
    }else{
        http_response_code(405);$out=['error'=>'GET or POST JSON only.'];
    }
    echo json_encode($out,JSON_THROW_ON_ERROR);
}catch(InvalidArgumentException|JsonException $e){
    http_response_code(422);
    echo json_encode(['error'=>$e->getMessage()]);
}catch(Throwable $e){
    http_response_code(500);
    echo json_encode(['error'=>'The review could not complete. Check the input and server log.']);
}
