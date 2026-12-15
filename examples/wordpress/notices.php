<?php
/**
 * Plugin Name: Network maintenance notices (synthetic contract fixture)
 * Description: Exercises three versions of a REST provider in a disposable installation.
 */
defined('ABSPATH') || exit;

add_action('rest_api_init', static function () {
    register_rest_route('network/v1', '/notices/(?P<area>[a-z]+)', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => static function (WP_REST_Request $request) {
            $area = $request['area'];
            if (!in_array($area, ['central','north','west','empty'], true)) {
                return new WP_Error('unknown_area', 'Unknown service area', ['status'=>404]);
            }
            $release = $GLOBALS['fixture_release'] ?? 'stable';
            $events = [];
            $sites = ['central'=>['Central exchange','Civic centre'], 'north'=>['North park'],'west'=>['West harbour'],'empty'=>[]];
            foreach ($sites[$area] as $i=>$label) {
                $end = $area === 'west' ? null : '2027-01-12T04:00:00+00:00';
                $notice = [
                    'id'=>intval(crc32($label)), 'site'=>$label,
                    'state'=>$area === 'west' ? 'in_progress' : 'planned',
                    'ends_at'=>$end,
                ];
                if ($release !== 'stable') {
                    $notice['window'] = ['end'=>$end];
                    $notice['reference'] = 'MAINT-'.$notice['id'];
                }
                if ($release === 'breaking') {
                    unset($notice['ends_at']);
                    if ($area === 'north') $notice['id'] = (string) $notice['id'];
                    if ($area === 'west') $notice['state'] = 'active';
                }
                $events[] = $notice;
            }
            return new WP_REST_Response(['events'=>$events,'area'=>$area],200,['X-Total-Count'=>(string)count($events)]);
        },
    ]);
});
