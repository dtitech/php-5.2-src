--TEST--
Options type checks
--SKIPIF--
<?php if (!extension_loaded("openssl")) print "skip"; ?>
--FILE--
<?php
$x = openssl_pkey_new();
$csr = openssl_csr_new(array("countryName" => "DE"), $x, array("x509_extensions" => 0xDEADBEEF));
?>
DONE
--EXPECT--
DONE
