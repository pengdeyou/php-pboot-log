<?php

declare(strict_types=1);

namespace PbootLog;

/**
 * **统一日志记录** ✓（F03 ✓ —— 字段名跨语言完全一致 ✓）。
 */
final class Entry
{
    public string $logId = '';
    public string $logType = '';
    public string $logLevel = '';
    public string $tenantId = '';
    public string $traceId = '';
    public int $timestamp = 0;
    public string $title = '';
    public string $message = '';
    public string $data = '';
    public string $exceptionName = '';
    public string $stackTrace = '';
    public string $fileName = '';
    public int $lineNumber = 0;
}
