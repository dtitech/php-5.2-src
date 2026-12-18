--TEST--
sni_server
--SKIPIF--
<?php
if (!extension_loaded("openssl")) die("skip openssl not loaded");
--FILE--
<?php
$serverCode = <<<CODE
    \$flags = STREAM_SERVER_BIND|STREAM_SERVER_LISTEN;
    \$ctx = stream_context_create(array('ssl' => array(
        'local_cert' => dirname(__FILE__) . '/domain1.pem',
        'SNI_server_certs' => array(
            "domain1.com" => dirname(__FILE__) . "/sni_server_domain1.pem",
            "domain2.com" => dirname(__FILE__) . "/sni_server_domain2.pem",
            "domain3.com" => dirname(__FILE__) . "/sni_server_domain3.pem"
        )
    )));

    \$server = stream_socket_server('tls://127.0.0.1:64321', \$errno, \$errstr, \$flags, \$ctx);
    phpt_notify();

    for (\$i=0; \$i < 3; \$i++) {
        @stream_socket_accept(\$server, 3);
    }
CODE;

$clientCode = <<<CODE
    \$flags = STREAM_CLIENT_CONNECT;
    \$ctxArr = array(
        'verify_peer'  => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true,
        'cafile' => dirname(__FILE__) . '/sni_server_ca.pem',
        'capture_peer_cert' => true
    );

    phpt_wait();

    \$ctxArr['peer_name'] = 'domain1.com';
    \$ctx = stream_context_create(array('ssl' => \$ctxArr));
    \$client = stream_socket_client("tls://127.0.0.1:64321", \$errno, \$errstr, 1, \$flags, \$ctx);
    \$cert = stream_context_get_options(\$ctx);
    \$cert_pcrt = \$cert['ssl']['peer_certificate'];
    \$cert_pcd = openssl_x509_parse(\$cert_pcrt);
    var_dump(\$cert_pcd['subject']['CN']);

    \$ctxArr['peer_name'] = 'domain2.com';
    \$ctx = stream_context_create(array('ssl' => \$ctxArr));
    \$client = @stream_socket_client("tls://127.0.0.1:64321", \$errno, \$errstr, 1, \$flags, \$ctx);
    \$cert = stream_context_get_options(\$ctx);
    \$cert_pcrt = \$cert['ssl']['peer_certificate'];
    \$cert_pcd = openssl_x509_parse(\$cert_pcrt);
    var_dump(\$cert_pcd['subject']['CN']);

    \$ctxArr['peer_name'] = 'domain3.com';
    \$ctx = stream_context_create(array('ssl' => \$ctxArr));
    \$client = @stream_socket_client("tls://127.0.0.1:64321", \$errno, \$errstr, 1, \$flags, \$ctx);
    \$cert = stream_context_get_options(\$ctx);
    \$cert_pcrt = \$cert['ssl']['peer_certificate'];
    \$cert_pcd = openssl_x509_parse(\$cert_pcrt);
    var_dump(\$cert_pcd['subject']['CN']);
CODE;

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
--EXPECTF--
string(%d) "domain1.com"
string(%d) "domain2.com"
string(%d) "domain3.com"
