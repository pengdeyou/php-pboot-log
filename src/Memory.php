<?php

declare(strict_types=1);

namespace PbootLog;

/**
 * **内存 provider** ✓（F01 ✓ —— **零依赖** ✓）。
 */
final class Memory
{
    /** @var array<int, Entry> */
    private array $entries = [];
    private int $capacity;
    private string $threshold;
    private int $counter = 0;

    /** 造 provider ✓（**容量 ≤ 0 → 不限** ✓ —— F17 ✓）。 */
    public function __construct(int $capacity = 0, string $threshold = '')
    {
        $this->capacity = $capacity;
        $this->threshold = $threshold === '' ? Rules::DEFAULT_THRESHOLD : $threshold;
    }

    /** 造**日志 ID** ✓（F13 ✓ —— 非空 ✓）。 */
    private function newLogId(): string
    {
        $this->counter++;
        return 'log-' . $this->counter;
    }

    /**
     * 记录一条 ✓（F04/F05/F06/F08/F09/F12/F13 ✓）。
     *
     * @return string 统一码 ✓
     */
    public function record(?Entry $entry): string
    {
        if ($entry === null) {
            return LogCode::INVALID_PARAM;
        }
        // **API 日志恒为 `INFO`** ✓ · **ERROR 日志恒为 `ERROR`** ✓（F04/F06/F07 ✓）
        $level = Rules::normalizeLevel($entry->logLevel);
        if ($entry->logType === Rules::TYPE_API) {
            $level = Rules::LEVEL_INFO;
        } elseif ($entry->logType === Rules::TYPE_ERROR) {
            $level = Rules::LEVEL_ERROR;
        }
        // 各类别的**必填校验** ✓（F05/F06 ✓）
        if ($entry->logType === Rules::TYPE_USUAL && $entry->message === '') {
            return LogCode::INVALID_PARAM;
        }
        if ($entry->logType === Rules::TYPE_ERROR
            && ($entry->exceptionName === '' || $entry->message === '')) {
            return LogCode::INVALID_PARAM;
        }
        // **写入阈值**过滤 ✓（F08 ✓ —— 丢弃**不算错误** ✓）
        if (Rules::levelOrder($level) < Rules::levelOrder($this->threshold)) {
            return LogCode::OK;
        }
        $out = clone $entry;
        $out->logLevel = $level;
        if ($out->logId === '') {
            $out->logId = $this->newLogId();
        }
        if ($out->timestamp === 0) {
            $out->timestamp = (int) (microtime(true) * 1000);
        }
        $out->exceptionName = Rules::truncateExceptionName($out->exceptionName);
        $out->stackTrace = Rules::truncateStack($out->stackTrace);
        $out->data = $this->maskData($out->data);
        $this->entries[] = $out;
        // **容量上限** —— 丢弃最旧一条 ✓（F17 ✓ —— 不是清空 ✓）
        if ($this->capacity > 0) {
            while (count($this->entries) > $this->capacity) {
                array_shift($this->entries);
            }
        }
        return LogCode::OK;
    }

    /** 对**业务数据**脱敏 ✓（F11/F18 ✓）。 */
    private function maskData(string $data): string
    {
        if ($data === '') {
            return '';
        }
        $lower = strtolower($data);
        foreach (['password', 'passwd', 'secret', 'token'] as $key) {
            if (str_contains($lower, $key)) {
                return Rules::MASK_PLACEHOLDER;
            }
        }
        return $data;
    }

    /**
     * 查询 ✓（F14/F15/F16/F20 ✓）。
     *
     * @return array{items: array<int, Entry>, total: int, offset: int, limit: int} 查询结果 ✓
     */
    public function query(?Filter $filter = null): array
    {
        $filter = $filter ?? Filter::create();
        $limit = Rules::normalizeLimit($filter->limit);
        $offset = Rules::normalizeOffset($filter->offset);
        $matched = [];
        foreach ($this->entries as $entry) {
            if ($this->matchFilter($entry, $filter)) {
                $matched[] = $entry;
            }
        }
        // **默认按时间倒序** ✓（F16 ✓ —— 同毫秒按插入序倒序 ✓ —— 后写的在前 ✓）
        $order = [];
        foreach ($matched as $index => $entry) {
            $order[] = [$index, $entry];
        }
        usort($order, static function (array $a, array $b): int {
            if ($a[1]->timestamp !== $b[1]->timestamp) {
                return $b[1]->timestamp <=> $a[1]->timestamp;
            }
            return $b[0] <=> $a[0];
        });
        $items = [];
        foreach ($order as $pair) {
            $items[] = $pair[1];
        }
        $total = count($items);
        $page = array_slice($items, $offset, $limit);
        return ['items' => $page, 'total' => $total, 'offset' => $offset, 'limit' => $limit];
    }

    /** 判定记录**是否命中** ✓（F14 ✓ —— 条件之间是**与**关系 ✓）。 */
    private function matchFilter(Entry $entry, Filter $filter): bool
    {
        if ($filter->logType !== '' && $filter->logType !== $entry->logType) {
            return false;
        }
        if ($filter->logLevel !== ''
            && Rules::levelOrder($entry->logLevel) < Rules::levelOrder($filter->logLevel)) {
            return false;
        }
        if ($filter->tenantId !== '' && $filter->tenantId !== $entry->tenantId) {
            return false;
        }
        if ($filter->traceId !== '' && $filter->traceId !== $entry->traceId) {
            return false;
        }
        if ($filter->timeFrom !== 0 && $entry->timestamp < $filter->timeFrom) {
            return false;
        }
        if ($filter->timeTo !== 0 && $entry->timestamp > $filter->timeTo) {
            return false;
        }
        if ($filter->keyword !== '') {
            $keyword = mb_strtolower($filter->keyword);
            if (!str_contains(mb_strtolower($entry->title), $keyword)
                && !str_contains(mb_strtolower($entry->message), $keyword)) {
                return false;
            }
        }
        return true;
    }

    /** 清空 ✓（F01 ✓ —— **幂等** ✓）。 */
    public function clear(): string
    {
        $this->entries = [];
        return LogCode::OK;
    }

    /** 取**记录总数** ✓（F17 ✓）。 */
    public function total(): int
    {
        return count($this->entries);
    }
}
