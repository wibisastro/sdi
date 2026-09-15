<?php

namespace App\sdi\lib;
use Exception;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Client;
use stdClass;

/**
 * DSSDClient is a class that handles DSSN REST API.
 * See: https://sipd.go.id/ewalidata/api_docs
 */
class DSSDClient
{
    /**
     * DSSD base endpoint
     * @var string
     */
    protected $base_url = "https://sipd.go.id";

    /**
     * DSSD Reference endpoint.
     * API mengambil referensi data statistik sektoral
     * @var string
     */
    protected $get_ref_dssd_endpoint = "/ewalidata/serv/get_ref_dssd";

    /**
     * DSSD endpoint.
     * API mengambil hasil entry data statistik sektoral.
     * @var string
     */
    protected $get_dssd_endpoint = "/ewalidata/serv/get_dssd";

     /**
     * DSSD Final endpoint.
     * API mengambil hasil entry data statistik sektoral yang sudah final.
     * @var string
     */
    protected $get_dssd_final_endpoint = "/ewalidata/serv/get_dssd_final";

    /**
     * Push disable endpoint.
     * API mengirim data usulan disable untuk data statistik sektoral 
     * yang tidak dapat dilengkapi.
     * @var string
     */
    protected $push_disable_dssd_endpoint = "/ewalidata/serv/push_disable_dssd";

     /**
     * Push endpoint.
     * API mengirim data indikator daerah ke e-database.
     * @var string
     */
    protected $push_dssd_endpoint = "/ewalidata/serv/push_dssd";

    /**
     * @var string
     */
    private $apikey;

    /**
     * Guzzle HTTP Client instance.
     * @var \GuzzleHttp\Client
     */
    private $http;

    /**
     * HTTP Request timeout in seconds. Default to 30 second.
     * @var float
     */
    public $timeout = 30.0;

    /**
     * Guzzle HTTP Client verify SSL. Default to true.
     * @var 
     */
    public $verifySsl = true;

    /**
     * Debug mode.
     * @var 
     */
    public $debug = false;

    /**
     * Cache store for Cached. Default to null
     * @var 
     */
    public $cacheStore = null;

    public function __construct(string $apikey, bool $verifySsl=true, float $timeout=30.0)
    {
        $this->apikey = $apikey;
        $this->verifySsl = $verifySsl;
        $this->timeout = $timeout;

        // Init HTTP Client
        $this->initHttpClient();
    }

    /**
     * Get DSSD Reference.
     * @param \App\sdi\lib\GetDSSDParameter $parameter
     * @throws \App\sdi\lib\DSSDClientException
     * @return mixed
     */
    public function GetDSSDReference(GetDSSDParameter $parameter)
    {
        $query = "";

        try {
            $query = $parameter->toQueryString();
        } catch(GetDSSDParameterException $e) {
            throw $e;
        }

        $endpoint = "{$this->get_ref_dssd_endpoint}?$query";

        try {
            $resp = $this->http->request('GET', $endpoint, $this->GetRequestHeader());

            $code = $resp->getStatusCode();

            if ($code >= 200 && $code < 300) {
                return $this->DSSDReferenceResponseHandler($resp);
            } else {
                throw new DSSDClientException($resp->getBody(), $resp->getStatusCode());
            }
        } catch(ClientException $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        } catch(DSSDClientException $e) {
            throw $e;
        } catch(Exception $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * Get DSSD data with pagination
     * @param \App\sdi\lib\GetDSSDParameter $parameter
     * @throws \App\sdi\lib\DSSDClientException
     * @return mixed
     */
    public function GetDSSD(GetDSSDParameter $parameter)
    {
        $query = "";

        try {
            $query = $parameter->toQueryString();
        } catch(GetDSSDParameterException $e) {
            throw $e;
        }

        $endpoint = "{$this->get_dssd_endpoint}?{$query}";

        try {
            $resp = $this->http->request('GET', $endpoint, $this->GetRequestHeader());

            $code = $resp->getStatusCode();

            if ($code >= 200 && $code < 300) {
                return $this->DSSDResponseHandler($resp);
            } else {
                throw new DSSDClientException($resp->getBody(), $resp->getStatusCode());
            }
        } catch(ClientException $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        } catch(DSSDClientException $e) {
            throw $e;
        } catch(Exception $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * Get DSSD final data
     * @param \App\sdi\lib\GetDSSDParameter $parameter
     * @throws \App\sdi\lib\DSSDClientException
     * @return mixed
     */
    public function GetDSSDFinal(GetDSSDParameter $parameter)
    {
        $query = "";

        try {
            $query = $parameter->toQueryString();
        } catch(GetDSSDParameterException $e) {
            throw $e;
        }

        $endpoint = "{$this->get_dssd_final_endpoint}?{$query}";

        try {
            $resp = $this->http->request('GET', $endpoint, $this->GetRequestHeader());

            $code = $resp->getStatusCode();

            if ($code >= 200 && $code < 300) {
                return $this->DSSDFinalResponseHandler($resp);
            } else {
                throw new DSSDClientException($resp->getBody(), $resp->getStatusCode());
            }
        } catch(ClientException $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        } catch(DSSDClientException $e) {
            throw $e;
        } catch(Exception $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * Push DSSD data.
     * See: https://sipd.go.id/ewalidata/api_docs/push_dssd/?detail&token=cHVzaF9kc3NkL3lhbWwvcHVzaF92MS55YW1s
     * @param \App\sdi\lib\PushDSSDPayload $payload
     * @throws \App\sdi\lib\DSSDClientException
     * @return mixed
     */
    public function Push(PushDSSDPayload $payload) {

        try {
            $resp = $this->http->request(
                'POST', 
                $this->push_dssd_endpoint, 
                array_merge(
                    $this->GetRequestHeader(), 
                    ["json" => $payload->serialize()]
                )

            );

            $code = $resp->getStatusCode();

            if ($code >= 200 && $code < 300) {
                return $this->DSSDPushResponseHandler($resp);
            } else {
                throw new DSSDClientException($resp->getBody(), $resp->getStatusCode());
            }
        } catch(ClientException $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        } catch(DSSDClientException $e) {
            throw $e;
        } catch(Exception $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * Disable DSSD data.
     * See: https://sipd.go.id/ewalidata/api_docs/push_disable_dssd/?detail&token=cHVzaF9kaXNhYmxlX2Rzc2QveWFtbC9wdXNoX3YxLnlhbWw=
     * @param \App\sdi\lib\PushDSSDPayload $payload
     * @throws \App\sdi\lib\DSSDClientException
     * @return mixed
     */
    public function Disable(PushDSSDPayload $payload) {

        try {
            $resp = $this->http->request(
                'POST', 
                $this->push_disable_dssd_endpoint, 
                array_merge(
                    $this->GetRequestHeader(), 
                    ["json" => $payload->serialize()]
                )

            );

            $code = $resp->getStatusCode();

            if ($code >= 200 && $code < 300) {
                return $this->DSSDPushResponseHandler($resp);
            } else {
                throw new DSSDClientException($resp->getBody(), $resp->getStatusCode());
            }
        } catch(ClientException $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        } catch(DSSDClientException $e) {
            throw $e;
        } catch(Exception $e) {
            throw new DSSDClientException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * DSSDFinal Response Handler.
     * @param mixed $response
     * @return mixed
     */
    private function DSSDFinalResponseHandler($response)
    {
        return $this->parseResponse($response);
    }

    /**
     * DSSD Response Handler.
     * @param mixed $response
     * @return mixed
     */
    private function DSSDResponseHandler($response)
    {
        return $this->parseResponse($response);
    }

    /**
     * DSSD Reference Response Handler.
     * @param mixed $response
     * @return mixed
     */
    private function DSSDReferenceResponseHandler($response)
    {
        return $this->parseResponse($response);
    }

    private function DSSDPushResponseHandler($response)
    {
        return $this->parseResponse($response);
    }

    /**
     * parseResponse parse DSSD response json into array.
     * @param mixed $response
     * @return mixed
     */
    private function parseResponse($response)
    {
        $body = $response->getBody();
        $decoded = json_decode($body, true);
        return $decoded;
    }

    /**
     * Get DSSD requests headers.
     * @return array{Accept: string, Authorization: string, Content-Type: string[]}
     */
    private function GetRequestHeader()
    {
        return [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Authorization' => "Bearer {$this->apikey}",
            ]
        ];
    }

    /**
     * Initialize http client.
     * See: https://docs.guzzlephp.org/en/6.5/
     * @return void
     */
    private function initHttpClient()
    {
        $this->http = new Client([
            'base_uri' => &$this->base_url,
            'timeout'  => &$this->timeout,
            'verify' => &$this->verifySsl,
            'debug' => &$this->debug,
        ]);
    }
}

class GetDSSDParameterException extends Exception {
    public function __construct($message, $code = 0, ?Exception $previous = null) {
        parent::__construct($message, $code, $previous);
    }
}

/**
 * Get DSSD Parameter.
 */
class GetDSSDParameter {
     /**
     * Kode pemda
     * Diisi dengan kode pemda.
     * @var string
     */
    public string $kodepemda;

    /**
     * Parameter tahun
     * @var int
     */
    public int $tahun;

    /**
     * Parameter data collection limit
     * @var int
     */
    public int $limit;

    /**
     * 
     * Parameter data collection offset
     * @var int
     */
    public int $offset;

    /**
     * Page numbers
     * @var 
     */
    public $page;

    public function __construct(string $kodepemda = "", int $page = 1, int $limit = 10) {
        $this->kodepemda = $kodepemda;
        $this->limit = $limit;
        $this->page = $page;
        $this->offset = 0;
    }

    /**
     * Summary of toQueryString`
     * @return string
     */
    public function toQueryString() {

        $this->setOffset();
        $this->validate();

        $parameters = [];

        foreach(get_object_vars($this) as $key => $value) {
            if ($value !== null) {
                $parameters[$key] = $value;
            }
        }
        return http_build_query($parameters);
    }

    private function validate() {
        if (empty($this->kodepemda)) {
            throw new GetDSSDParameterException("Parameter kodepemda is required");
        }

        //// Tested that APIs tahun filter is not working is not working
        // if (empty($this->tahun)) {
        //     throw new GetDSSDParameterException("Parameter tahun is required");
        // }

        if (empty($this->limit)) {
            throw new GetDSSDParameterException("Parameter limit is required");
        }
        if ($this->offset < 0) {
            throw new GetDSSDParameterException("Parameter offset is required");
        }
    }

    /**
     * Converts page value to offset if offset is not set and vice versa.
     * @return void
     */
    private function setOffset() {
        if (is_null($this->offset)) {
            $this->offset = ($this->page - 1) * $this->limit;
            unset($this->page);
        }
    }
}

/**
 * DSSD Collection. A simple implementation of Collection pattern. 
 * NOT IMPLEMENTED yet.
 */
class DSSDCollection
{
    /**
     * Raw array data
     * @var array
     */
    private $data;

    /**
     * Summary of __construct
     * @param array $data
     */
    public function __construct(array $data)
    {
        $this->data = [];

        foreach ($data as &$raw) {
            $this->Push($raw);
        }
    }

    /**
     * Returns collections as array representation.
     * @return array
     */
    public function ToArray()
    {
        $results = [];
        foreach ($this->data as $key => $d) {
            $results[] = $d;
        }
        return $results;
    }

    /**
     * Push element into collection.
     * @var mixed $d
     * @return void
     */
    public function Push($d)
    {   
        $this->data[$this->getObjectID($d)] = $d;
    }

    /**
     * Remove element from collection.
     * @param mixed $d
     * @return bool
     */
    public function Pop($d)
    {
        if (!$this->Exists($d)) {
            return false;
        }
        unset($this->data[$this->getObjectID($d)]);
        return true;
    }

    /**
     * Returns paginated representation of collection.
     * @param mixed $page
     * @param mixed $perPage
     * @return array
     */
    public function Paginate($page, $perPage)
    {
        $offset = ($page - 1) * $perPage;
        $total = count($this->data);

        $paged = array_slice($this->data, $offset, $perPage);
        $totalPages = ceil($total / $perPage);
        
        return [
            'data' => $paged,
            'total' => $total,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'perPage' => $perPage,
            'from' => $offset,
            'to' => $offset + $perPage
        ];
    }

    /**
     * Check if element exists in collection.
     * @param mixed $d
     * @return bool
     */
    public function Exists($d)
    {
        return isset($this->data[$this->getObjectID($d)]);
    }

    /**
     * Give Identity to each object. if the object is recreated or destroyed, 
     * it will have a new identity.
     * @param mixed $d
     * @return string
     */
    private function getObjectID($d)
    {
        return spl_object_hash($d);
    }
}

/**
 * DSSD Reference model.
 */
class DSSDReference 
{
    public mixed $id;
    public int $rownum;
    public string $kodeindikator;
    public string $uraian_indikator;
    public string $satuan;
    public string $definisi_operasional;
    public array $tag;
    public string $bidangurusan;
    public array $mendukung_subkegiatan;
    public string $status;
    public string $lastupdate;
}

/**
 * DSSD Client exceptions wrapper.
 */
class DSSDClientException extends Exception
{
    public function __construct($message, $code = 0, ?Exception $previous = null) {
        parent::__construct($message, $code, $previous);
        $this->code = $code;
        $this->message = $message;
    }
}

class PushDSSDPayload {
    /**
     * Returns array of data representation to send to DSSD.
     * @return array
     */

    public array $data;

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public function serialize(): array {
        return [
            'data' => $this->data,
        ];
    }
}

/**
 * PushDSSDParameter
 */
class PushDSSDParameter {
    /**
     * Kode pemda
     * Diisi dengan kode pemda.
     * @var string
     */
    public string $kodepemda;

    /**
     * Tahun
     * @var string
     */
    public string $tahun;

    // {
    //     "kodeindikator": "1.01.000474",
    //     "kodepemda": "3402",
    //     "tahun": "2018",
    //     "data": "23",
    //     "produsen_data": "dinas pendidikan",
    //     "produsen_data_email": "disdik@bantulkab.go.id"
    // }
    /**
     * Summary of data
     * @var array{PushDSSDPayload}
     */
    public array $data;

    public PushDSSDPayload $payload;

    public function __construct(string $kodepemda, string $tahun, PushDSSDPayload ...$payload) {
        $this->kodepemda = $kodepemda;
        $this->tahun = $tahun;
        $this->data = $payload;
    }

    /**
     * toArray returns an array representations of PushDSSDParameter
     * @return string
     */
    public function toArray() {

        $this->setData();
        $this->validate();

        $parameters = [];

        foreach(get_object_vars($this) as $key => $value) {
            if ($value !== null) {
                $parameters[$key] = $value;
            }
        }
        return http_build_query($parameters);
    }

    private function validate() {
        if (empty($this->kodepemda)) {
            throw new GetDSSDParameterException("Parameter kodepemda is required");
        }

        if (empty($this->tahun)) {
            throw new GetDSSDParameterException("Parameter tahun is required");
        }
    }

    /**
     * Converts page value to offset if offset is not set and vice versa.
     * @return void
     */
    private function setData() {
        $this->data = $this->payload->serialize();
    }
}