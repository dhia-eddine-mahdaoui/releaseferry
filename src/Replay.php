<?php
declare(strict_types=1);
namespace Ferry;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\Router;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Foundation\Application;
use RuntimeException;

final class Replay
{
    public static function run(\stdClass $capture):array
    {
        require_once dirname(__DIR__).'/examples/laravel/NoticeController.php';
        $result=['laravel'=>Application::VERSION,'wordpress'=>$capture->wordpress,'php'=>PHP_VERSION,'matrix'=>[]];
        foreach (['current','next'] as $consumer) {
            $policy=Contract::load(file_get_contents(dirname(__DIR__)."/examples/$consumer.json"));
            $base=$capture->releases->{$consumer==='current'?'stable':'bridge'};
            foreach ($capture->releases as $name=>$batch) {
                $review=Contract::compare($policy,$base,$batch);
                $responses=[];
                foreach ($review['cases'] as $i=>$case) {
                    $area=$case['case'];
                    $sample=$batch->$area;
                    $http=new Factory();
                    $http->preventStrayRequests();
                    $http->fake(['provider.invalid/*'=>Factory::response(json_encode($sample->body,JSON_THROW_ON_ERROR),$sample->status,(array)$sample->headers)]);
                    $controller=new \NoticeController($http,$consumer==='next');
                    $app=new Container();
                    $app->bind(\Illuminate\Routing\Contracts\CallableDispatcher::class, fn() => new \Illuminate\Routing\CallableDispatcher($app));
                    $router=new Router(new Dispatcher($app),$app);
                    $router->get('mobile/{area}',fn(string $area)=>$controller($area));
                    $response=$router->dispatch(Request::create('/mobile/'.$area));
                    $status=$response->getStatusCode();
                    $responses[$area]=$status;
                    if ($status!==$policy->$area->status && !$case['candidate']) {
                        $review['cases'][$i]['candidate'][]=['path'=>'/mobile/'.$area,'expected'=>(string)$policy->$area->status,'actual'=>(string)$status];
                        $review['decision']='block';
                    }
                    if ($responses[$area]===200 && count($response->getData()->notices)!==count($sample->body->events)) {
                        throw new RuntimeException('Lost notices during conversion.');
                    }
                }
                $result['matrix'][$consumer][$name]=$review+['http'=>$responses];
            }
        }
        return $result;
    }
}
