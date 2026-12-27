<?php

declare(strict_types=1);

namespace HiTechCloud\BillManager\Storage\Tests;

use HiTechCloud\BillManager\Testing\ServiceModuleTestCase;

final class ModuleTest extends ServiceModuleTestCase
{
    protected function group(): string
    {
        return 'storage';
    }

    protected function entry(): string
    {
        return dirname(__DIR__) . '/processing/pmhitechcloudstorage';
    }
}
