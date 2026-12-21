<?php namespace HeredocLabelCase;
$x = <<<EOT
eot class Fake {}
EOT;
$y = <<<'eot'
EOT interface FakeInterface {}
  eot;
class Real {}
