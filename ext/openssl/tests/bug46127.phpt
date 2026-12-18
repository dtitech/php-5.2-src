--TEST--
#46127, openssl_sign/verify: accept different algos 
--SKIPIF--
<?php 
if (!extension_loaded("openssl")) die("skip openssl not loaded");
if (!function_exists("proc_open")) die("skip no proc_open");
if (OPENSSL_VERSION_NUMBER < 0x009070af) die("skip openssl version too low");
--FILE--
<?php
$certFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'bug46127.pem.tmp';

$serverCode = <<<CODE
    \$serverUri = "ssl://127.0.0.1:64321";
    \$serverFlags = STREAM_SERVER_BIND | STREAM_SERVER_LISTEN;
    \$serverCtx = stream_context_create(array('ssl' => array(
        'local_cert' => dirname(__FILE__) . '/bug46127.pem.tmp',
    )));

    \$sock = stream_socket_server(\$serverUri, \$errno, \$errstr, \$serverFlags, \$serverCtx);
    phpt_notify();

    \$link = stream_socket_accept(\$sock);
    fwrite(\$link, "Sending bug 46127\n");
CODE;

$clientCode = <<<CODE
    \$serverUri = "ssl://127.0.0.1:64321";
    \$clientFlags = STREAM_CLIENT_CONNECT;

    \$clientCtx = stream_context_create(array('ssl' => array(
        'verify_peer' => false,
        'verify_peer_name' => false
    )));

    phpt_wait();
    \$sock = stream_socket_client(\$serverUri, \$errno, \$errstr, 2, \$clientFlags, \$clientCtx);

    echo fgets(\$sock);
CODE;

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveNewCertAsFileWithKey('bug46127', $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
--CLEAN--
<?php
@unlink(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'bug46127.pem.tmp');
?>
--EXPECT--
Sending bug 46127
