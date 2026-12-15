<?php namespace App\sdi;

class importxls extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        // impor massal: webmaster
        $self->ses->authenticate('webmaster');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Import XLS');
        $self->content();
    }

    function importDataPuskesmas()
    {
        global $self, $doc;

        $data = $_POST['data'];
        $self->importDataPuskesmas($data);

        $response = $doc->response('success', 'infoSnackbar');
        return $doc->responseGet($response);
    }

    function importDataDesa()
    {
        global $self, $doc;

        $data = $_POST['data'];
        $self->importDataDesa($data);

        $response = $doc->response('success', 'infoSnackbar');
        return $doc->responseGet($response);
    }

    function importDataStunting()
    {
        global $self, $doc;

        $data = $_POST['data'];
        $self->importDataStunting($data);

        $response = $doc->response('success', 'infoSnackbar');
        return $doc->responseGet($response);
    }

    function importData()
    {
        global $self, $doc;

        $data = $_POST['data'];
        $self->importDataSpasial($data);

        $response = $doc->response('success', 'infoSnackbar');
        return $doc->responseGet($response);
    }
}