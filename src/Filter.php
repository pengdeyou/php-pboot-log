<?php

declare(strict_types=1);

namespace PbootLog;

/**
 * **查询条件** ✓（F14 ✓）与**查询结果** ✓（F20 ✓）。
 */
final class Filter
{
    public string $logType = '';
    public string $logLevel = '';
    public string $tenantId = '';
    public string $traceId = '';
    public int $timeFrom = 0;
    public int $timeTo = 0;
    public string $keyword = '';
    public int $offset = 0;
    public int $limit = 0;

    /** 造查询条件 ✓。 */
    public static function create(): self
    {
        return new self();
    }
}
