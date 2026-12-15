<?php
// Executed inside WordPress by wp eval-file, after plugin activation.
$result = ['wordpress'=>get_bloginfo('version'), 'php'=>PHP_VERSION, 'releases'=>[]];
foreach (['stable','breaking','bridge'] as $release) {
    $GLOBALS['fixture_release'] = $release;
    foreach (['central','north','west','empty','unknown'] as $area) {
        $path = '/network/v1/notices/'.$area;
        $res = rest_do_request(new WP_REST_Request('GET', $path));
        $result['releases'][$release][$area]=[
            'route'=>'GET '.$path,
            'status'=>$res->get_status(),
            'headers'=>$res->get_headers(),
            'body'=>rest_get_server()->response_to_data($res,false)
        ];
    }
}
echo wp_json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";
