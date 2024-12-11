<?php

namespace App\Helpers;

use Mpdf\Mpdf as BaseMpdf;
use Mpdf\MpdfException;

class Mpdf extends BaseMpdf
{
    /**
     * @throws MpdfException
     */
    public function __construct(array $config = [], $container = null)
    {
        if (!isset($config['tempDir'])) {
            $config['tempDir'] = storage_path('app');
        }
        parent::__construct($config, $container);
    }
}
