--TEST--
Basic bitwise stream crypto context flag assignment
--SKIPIF--
<?php
if (!extension_loaded("openssl")) die("skip openssl not loaded");
if (!function_exists("proc_open")) die("skip no proc_open");
--FILE--
<?php
$certFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'stream_crypto_flags_001.pem.tmp';
$cacertFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'stream_crypto_flags_001-ca.pem.tmp';

$serverCode = <<<CODE
    \$serverUri = "ssl://127.0.0.1:64321";
    \$serverFlags = STREAM_SERVER_BIND | STREAM_SERVER_LISTEN;
    \$serverCtx = stream_context_create(array('ssl' => array(
        'local_cert' => dirname(__FILE__) . '/stream_crypto_flags_001.pem.tmp'
    )));

    \$server = stream_socket_server(\$serverUri, \$errno, \$errstr, \$serverFlags, \$serverCtx);
    phpt_notify();

    @stream_socket_accept(\$server, 1);
    @stream_socket_accept(\$server, 1);
    @stream_socket_accept(\$server, 1);
CODE;

$clientCode = <<<CODE
    \$serverUri = "ssl://127.0.0.1:64321";
    \$clientFlags = STREAM_CLIENT_CONNECT;
    \$clientCtx = stream_context_create(array('ssl' => array(
        'verify_peer' => true,
        'cafile' => dirname(__FILE__) . '/stream_crypto_flags_001-ca.pem.tmp',
        'peer_name' => 'stream_crypto_flags_001',
    )));

    phpt_wait();

    stream_context_set_option(\$clientCtx, 'ssl', 'crypto_method', STREAM_CRYPTO_METHOD_TLSv1_0_CLIENT);
    var_dump(stream_socket_client(\$serverUri, \$errno, \$errstr, 1, \$clientFlags, \$clientCtx));

    stream_context_set_option(\$clientCtx, 'ssl', 'crypto_method', STREAM_CRYPTO_METHOD_TLS_CLIENT);
    var_dump(stream_socket_client(\$serverUri, \$errno, \$errstr, 1, \$clientFlags, \$clientCtx));
CODE;

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveCaCert($cacertFile);
$certificateGenerator->saveNewCertAsFileWithKey('stream_crypto_flags_001', $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
--CLEAN--
<?php
@unlink(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'stream_crypto_flags_001.pem.tmp');
@unlink(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'stream_crypto_flags_001-ca.pem.tmp');
?>
--EXPECTF--
resource(%d) of type (stream)
resource(%d) of type (stream)
