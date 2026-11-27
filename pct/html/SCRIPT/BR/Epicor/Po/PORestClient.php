<?php
namespace Epicor\Po;

require_once '../../../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\HandlerStack;
use Psr\Http\Message\RequestInterface;
include_once($_SERVER['DOCUMENT_ROOT'] . '/pctCommon/logger.php');

function add_header($header, $value)
{
    return fn(callable $handler) => function (
        RequestInterface $request,
        array $options
    ) use ($handler, $header, $value) {
        $request = $request->withHeader($header, $value);
        return $handler($request, $options);
    };
}

class PORestClient
{
    private $client;

    function __construct($userKey, $wso2_api_key, $wso2_gateway) {
        $stack = new HandlerStack();
        $stack->setHandler(new CurlHandler());
        $stack->push(add_header('userkey', $userKey));
        $stack->push(add_header('Authorization', "Bearer $wso2_api_key"));

        $this->client = new Client([
            'base_uri' => $wso2_gateway,
            'timeout'  => 30.0,
            'handler' => $stack,
            'verify' => false
        ]);
    }

    function fetchPoHeader($epicorComp, $poNum) {
        global $logger;
        $response = $this->client->request('GET', "/epicor-proxy-ap/po/$epicorComp/$poNum");
        if($response->getStatusCode() == 200) {
            return json_decode($response->getBody());
        } else {
            $logger->error("failed to call /epicor-proxy-ap/po/$epicorComp/$poNum, code=".$response->getStatusCode());
        }
        return [];
    }

    function fetchPoDetails($epicorComp, $poNum) {
        global $logger;
        $response = $this->client->request('GET', "/epicor-proxy-ap/po/$epicorComp/$poNum/details");
        if($response->getStatusCode() == 200) {
            return json_decode($response->getBody());
        } else {
            $logger->error("failed to call /epicor-proxy-ap/po/$epicorComp/$poNum/details, code=".$response->getStatusCode());
        }
        return [];
    }

    function voidPo($epicorComp, $poNum) {
        $response = $this->client->request('POST', "/epicor-proxy-ap/po/$epicorComp/$poNum/void");
        $code = $response->getStatusCode(); // 200
        return $code == 200;
    }

    function handshake($prId) {
        $response = $this->client->request('POST', "/epicor-proxy-ap/pr/$prId/handshake");
        $code = $response->getStatusCode(); // 200
        return $code == 200;
    }
}