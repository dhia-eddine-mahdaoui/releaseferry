<?php
declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\JsonResponse;

/** The mobile API reads only a subset of the upstream WordPress document. */
final class NoticeController
{
    public function __construct(private Factory $http,private bool $nested) {}

    public function __invoke(string $area): JsonResponse
    {
        $response=$this->http->get("https://provider.invalid/wp-json/network/v1/notices/$area");
        if ($response->status()===404 && $response->json('code')==='unknown_area') {
            return new JsonResponse(['reason'=>'Unknown area'],404);
        }
        $events=$response->json('events');
        if (!$response->ok()||!is_array($events)||!array_is_list($events)
           ||(string)count($events)!==$response->header('X-Total-Count')) {
            return new JsonResponse(['reason'=>'Invalid upstream envelope'],502);
        }
        $cards=[];
        foreach ($events as $e) {
            $container=$this->nested?($e['window']??null):$e;
            $field=$this->nested?'end':'ends_at';
            if (!is_array($container)||!array_key_exists($field,$container)
               ||!is_int($e['id']??null)||!is_string($e['site']??null)
               ||!in_array($e['state']??null,['planned','in_progress'],true)) {
                return new JsonResponse(['reason'=>'Cannot build notice'],502);
            }
            $end=$container[$field];
            if ($end!==null && (!is_string($end)||strtotime($end)===false)) {
                return new JsonResponse(['reason'=>'Invalid end time'],502);
            }
            $cards[]=['noticeId'=>$e['id'],'location'=>$e['site'],'state'=>$e['state'],'until'=>$end];
        }
        return new JsonResponse(['notices'=>$cards]);
    }
}
