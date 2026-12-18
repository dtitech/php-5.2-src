--TEST--
capture_peer_cert context captures on verify failure
--SKIPIF--
<?php
if (!extension_loaded("openssl")) die("skip openssl not loaded");
if (!function_exists("proc_open")) die("skip no proc_open");
--FILE--
<?php
$certFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'capture_peer_cert_001.pem.tmp';
$cacertFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'capture_peer_cert_001-ca.pem.tmp';

$serverCode = <<<CODE
    \$serverUri = "ssl://127.0.0.1:64321";
    \$serverFlags = STREAM_SERVER_BIND | STREAM_SERVER_LISTEN;
    \$serverCtx = stream_context_create(array('ssl' => array(
        'local_cert' => dirname(__FILE__) . '/capture_peer_cert_001.pem.tmp'
    )));

    \$server = stream_socket_server(\$serverUri, \$errno, \$errstr, \$serverFlags, \$serverCtx);
    phpt_notify();

    @stream_socket_accept(\$server, 1);
CODE;

$clientCode = <<<CODE
    \$serverUri = "ssl://127.0.0.1:64321";
    \$clientFlags = STREAM_CLIENT_CONNECT;
    \$clientCtx = stream_context_create(array('ssl' => array(
        'capture_peer_cert' => true,
        'cafile' => dirname(__FILE__) . '/capture_peer_cert_001-ca.pem.tmp'
    )));

    phpt_wait();
    \$client = @stream_socket_client(\$serverUri, \$errno, \$errstr, 1, \$clientFlags, \$clientCtx);
    \$cert = stream_context_get_options(\$clientCtx);
    \$cert_peer = \$cert['ssl']['peer_certificate'];
    \$cert_pars = openssl_x509_parse(\$cert);
    var_dump(\$cert_pars['subject']['CN']);
CODE;

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveCaCert($cacertFile);
$certificateGenerator->saveNewCertAsFileWithKey('capture_peer_cert_001', $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
--CLEAN--
<?php
@unlink(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'capture_peer_cert_001.pem.tmp');
@unlink(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'capture_peer_cert_001-ca.pem.tmp');
?>
--EXPECTF--
string(%d) "capture_peer_cert_001"
