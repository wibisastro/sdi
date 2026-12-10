<?php namespace App\sdi;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Client;
use App\sdi\lib\Rahasia;

class payment extends \Gov2lib\api {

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
        $doc->body("pageTitle",'Payment');

        $self->content();
    }

    function calculator($amount){
        return ceil((0.71 / 100) * $amount);
    }

    function submit($vars){
        global $self;
        
        $data = $vars['data'];
        $total = $data['total'];

        $result = $this->qrCode($total);

        $encodedQr = urlencode($result['qr_string']);
        $qrLink = "https://api.qrserver.com/v1/create-qr-code/?size=400x400&data={$encodedQr}";

        $response = [
          'qr_string' => $result['qr_string'],
          'qr_link' => $qrLink,
          'amount' => $result['amount']
        ];

        return $response;
    }

    function qrCode($total){
        global $self;

        $username = Rahasia::baca('SDI_XENDIT_SECRET_KEY', 'xendit.secret');
        if ($username === '') { throw new \RuntimeException('SDI_XENDIT_SECRET_KEY / xml/xendit.secret belum dikonfigurasi'); }
        $password = '';
        $authToken = base64_encode("$username:$password");

        $referenceId = sprintf('%s%s', rand(1, 100), time());
        $totalAmount = $this->calculator($total) + $total;

        try {
            $client = new Client();

            $today = new \DateTime();
            $expirationDate = (clone $today)->add(new \DateInterval('P1D'));
            $expiresAt = $expirationDate->format(\DateTime::ATOM);

            $response = $client->request('POST', 'https://api.xendit.co/qr_codes', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Basic '. $authToken,
                ],
                'json' => [
                    "reference_id" => $referenceId,
                    "type" => "DYNAMIC",
                    "currency" => "IDR",
                    "amount" => $totalAmount,
                    "expires_at" => $expiresAt,
                    "external_id" => $referenceId,
                    "callback_url" => "https://kukar.kab.web.id/plan/callbackXendit"
                ]
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\GuzzleHttp\Exception\ClientException $e){
            $response = $e->getResponse();
            $responseData = json_decode($response->getBody()->getContents(), true);

            // TAMPILKAN SELURUH RESPON UNTUK DEBUGGING
            throw new \Exception("Xendit API Error: " . json_encode($responseData)); 
        }
    }

}