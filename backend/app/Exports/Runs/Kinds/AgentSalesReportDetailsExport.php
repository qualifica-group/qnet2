<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Exports\AgentSalesReport\AgentSalesReportDetailsExporter;
use App\Exports\AgentSalesReport\AgentSalesReportReader;

final class AgentSalesReportDetailsExport extends AgentSalesReportExport
{
    public function __construct(AgentSalesReportReader $reader, private readonly AgentSalesReportDetailsExporter $exporter)
    {
        parent::__construct($reader);
    }

    protected function writeBlocks(string $path, iterable $blocks): void
    {
        $this->exporter->write($path, $blocks);
    }
}
