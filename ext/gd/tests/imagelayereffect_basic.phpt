--TEST--
Testing imagelayereffect() of GD library
--CREDITS--
Rafael Dohms <rdohms [at] gmail [dot] com>
#testfest PHPSP on 2009-06-20
--SKIPIF--
<?php 
	if (!extension_loaded("gd")) die("skip GD not present");
	if (!GD_BUNDLED) die('skip function only available in bundled, external GD detected');
?>
--FILE--
<?php
$image = imagecreatetruecolor(180, 30);

$layer = imagelayereffect($image, IMG_EFFECT_REPLACE);
var_dump((bool) $layer);

include_once dirname(__FILE__) . '/func.inc';
test_image_equals_file(dirname(__FILE__) . '/imagelayereffect_basic.png', $image);
?>
--EXPECT--
bool(true)
The images are equal.
