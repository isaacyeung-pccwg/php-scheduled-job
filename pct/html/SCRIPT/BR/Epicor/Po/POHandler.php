<?php
namespace Epicor\Po;


require_once realpath(__DIR__.'/../../../vendor/autoload.php');

use Spatie\Async\Pool;
use Google\Cloud\PubSub\PubSubClient;

class POHandler {
    private $pubSub;
    private $prId;
    private $user;
    private $brId;

    function __construct($prId, $brId, $user) {
        $this->prId = $prId;
        $this->user = $user;
        $this->brId = $brId;
        $this->pubSub = new PubSubClient([
            'keyFile' => json_decode(file_get_contents(__DIR__.'/../../../../../phpInc/gcp-credentials.json'), true)
        ]);
    }

    public function run() {
        $pool = Pool::create();

        $pool[] = async(function () {
            $topic = $this->pubSub->topic('epicor_ap_channel_uk');

            $topic->publish([
                'data' => strval($this->prId),
                'attributes' => [
                    'MESSAGE_TYPE' => 'CREATE_PO_BR',
                    'USER' => $this->user,
                    'BR_ID' => $this->brId
                ]
            ]);

            return true;
        });

        await($pool);
    }
}