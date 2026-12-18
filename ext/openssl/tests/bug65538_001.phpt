--TEST--
Bug #65538: SSL context "cafile" supports stream wrappers
--SKIPIF--
<?php
if (!extension_loaded("openssl")) die("skip openssl not loaded");
if (!function_exists("proc_open")) die("skip no proc_open");
--FILE--
<?php
$certFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'bug65538_001.pem.tmp';
$cacertFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'bug65538_001-ca.pem.tmp';

$serverCode = <<<CODE
    \$serverUri = "ssl://127.0.0.1:64321";
    \$serverFlags = STREAM_SERVER_BIND | STREAM_SERVER_LISTEN;
    \$serverCtx = stream_context_create(array('ssl' => array(
        'local_cert' => dirname(__FILE__) . '/bug65538_001.pem.tmp',
    )));

    \$server = stream_socket_server(\$serverUri, \$errno, \$errstr, \$serverFlags, \$serverCtx);
    phpt_notify();

    \$client = @stream_socket_accept(\$server);
    if (\$client) {
        \$in = '';
        while (!preg_match('/\r?\n\r?\n/', \$in)) {
            \$in .= fread(\$client, 2048);
        }
        \$response = "HTTP/1.0 200 OK\r\n"
                  . "Content-Type: text/plain\r\n"
                  . "Content-Length: 12\r\n"
                  . "Connection: close\r\n"
                  . "\r\n"
                  . "Hello World!";
        fwrite(\$client, \$response);
        fclose(\$client);
    }
CODE;

$clientCode = <<<CODE
    \$serverUri = "https://127.0.0.1:64321/";
    \$clientCtx = stream_context_create(array('ssl' => array(
        'cafile' => 'file://' . dirname(__FILE__) . '/bug65538_001-ca.pem.tmp',
        'peer_name' => 'bug65538_001',
    )));

    phpt_wait();
    \$html = file_get_contents(\$serverUri, false, \$clientCtx);

    var_dump(\$html);
CODE;

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveCaCert($cacertFile);
$certificateGenerator->saveNewCertAsFileWithKey('bug65538_001', $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
--CLEAN--
<?php
@unlink(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'bug65538_001.pem.tmp');
@unlink(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'bug65538_001-ca.pem.tmp');
?>
--EXPECT--
string(12) "Hello World!"
