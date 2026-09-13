<?php namespace App\sdi;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Client;

class chatgpt extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Chatgpt');
        $self->loadTable();
        $self->content();
    }

    function table ($vars) {
        global $self, $doc, $scriptID;
        $data = $self->getRecords($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function chat($vars){
        global $self,$doc;

        $data = $vars['data'];
        $prompt = $data['prompt'];

        $apiKey = getenv('OPENAI_API_KEY') ?: ''; // kunci lama bocor di git history — rotasi (rencana §11)
        $client = new Client([
            'base_uri' => 'https://api.openai.com/v1/',
            'headers'  => [
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type'  => 'application/json',
            ],
        ]);

        try {
            $res = $client->post('responses', [
                'json' => [
                    'model' => 'gpt-4o-mini',
                    'input' =>  $prompt
                ]
            ]);

            $data = json_decode($res->getBody(), true);
            $text = $data['output'][0]['content'][0]['text'] ?? json_encode($data, JSON_PRETTY_PRINT);

            $response = $self->saveChat($prompt, $text);

            return $response;
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            if ($e->hasResponse()) {
                return "HTTP " . $e->getResponse()->getStatusCode() . " -> " .
                    $e->getResponse()->getBody();
            } else {
                return "Request error: " . $e->getMessage();
            }
        }
    }

    function loadChat($vars){
        global $self,$doc;

        $id = $vars['id'];
        $data = $self->loadChat($id);

        $response = [
          'prompt' => $data['prompt'],
          'response' => $this->formatResponse($data['response'])  
        ];

        return $response;
    }

    function formatResponse($text) {
        // Heading ### jadi <h3>
        $text = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $text);

        // Code block ```sql ... ``` → <pre><code class="sql">...</code></pre>
        $text = preg_replace('/```(\w+)?\n([\s\S]*?)```/', '<pre><code class="$1">$2</code></pre>', $text);

        // Inline code `code` → <code>code</code>
        $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);

        // List - item → <li>...</li>
        $text = preg_replace('/^- (.+)$/m', '<li>$1</li>', $text);
        $text = preg_replace('/(<li>.*<\/li>)/s', '<ul>$1</ul>', $text);

        // New line jadi <br> (opsional, biar rapi)
        $text = nl2br($text);

        return $text;
    }

}