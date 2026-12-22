<?php

declare(strict_types=1);

namespace PbootLog\Tests;

use PHPUnit\Framework\TestCase;
use PbootLog\Entry;
use PbootLog\Filter;
use PbootLog\LogCode;
use PbootLog\Memory;
use PbootLog\Rules;

/**
 * 日志审计语料对照 ✓（F01~F20 ✓）。
 *
 * 与 Go / Java / Python / Rust 跑**同一份语料** ✓。
 */
final class LogCorpusTest extends TestCase
{
    /** @return array<string, mixed> */
    private function corpus(): array
    {
        $raw = file_get_contents(__DIR__ . '/../testdata/log_corpus.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true);
        self::assertIsArray($data);
        return $data;
    }

    /** 造**三条测试记录** ✓。 */
    private function seedRecords(Memory $memory): void
    {
        $first = new Entry();
        $first->logType = 'USUAL';
        $first->logLevel = 'INFO';
        $first->message = 'order created';
        $first->title = '订单';
        $first->tenantId = 't1';
        $first->traceId = 'tr-1';
        $first->timestamp = 1000;
        $memory->record($first);

        $second = new Entry();
        $second->logType = 'USUAL';
        $second->logLevel = 'WARN';
        $second->message = 'order slow';
        $second->title = '订单';
        $second->tenantId = 't2';
        $second->traceId = 'tr-2';
        $second->timestamp = 2000;
        $memory->record($second);

        $third = new Entry();
        $third->logType = 'ERROR';
        $third->logLevel = 'ERROR';
        $third->message = 'order failed';
        $third->title = '错误';
        $third->exceptionName = 'java.lang.RuntimeException';
        $third->tenantId = 't1';
        $third->traceId = 'tr-1';
        $third->timestamp = 3000;
        $memory->record($third);
    }

    /** 逐条核对**日志级别** ✓（F07 ✓）。 */
    public function testLevel(): void
    {
        foreach ($this->corpus()['level_cases'] as $item) {
            self::assertSame(
                (int) $item['expect_level'],
                Rules::levelOrder($item['level'] ?? ''),
                $item['id'] . ' 级别序数'
            );
        }
    }

    /** 逐条核对**日志类别** ✓（F02/F04/F05/F06 ✓）。 */
    public function testType(): void
    {
        foreach ($this->corpus()['type_cases'] as $item) {
            $memory = new Memory(0, '');
            $entry = new Entry();
            $entry->logType = $item['log_type'] ?? '';
            $entry->message = 'x';
            if ($entry->logType === Rules::TYPE_ERROR) {
                $entry->exceptionName = 'java.lang.RuntimeException';
            }
            $memory->record($entry);
            $page = $memory->query();
            self::assertCount(1, $page['items'], $item['id'] . ' 条数');
            self::assertSame(
                (int) $item['expect_level'],
                Rules::levelOrder($page['items'][0]->logLevel),
                $item['id'] . ' 类别对应级别'
            );
        }
    }

    /** 逐条核对**记录** ✓（F04/F05/F06/F13 ✓）。 */
    public function testRecord(): void
    {
        foreach ($this->corpus()['record_cases'] as $item) {
            $id = $item['id'];
            $memory = new Memory(0, '');
            $entry = new Entry();
            $entry->logType = $item['log_type'] ?? '';
            $entry->message = $item['message'] ?? '';
            $entry->exceptionName = $item['exception_name'] ?? '';
            $entry->logId = $item['log_id'] ?? '';
            if (!empty($item['method'])) {
                $entry->title = $item['method'] . ' ' . ($item['path'] ?? '');
                $entry->message = $item['path'] ?? '';
            }
            $code = $memory->record($entry);
            self::assertSame($item['expect_code'] ?? '', $code, $id . ' 记录码');
            if (!empty($item['log_id'])) {
                // **相同 log_id 重复记录 → 两条都留下** ✓（F13 ✓）
                $memory->record($entry);
            }
            if (!empty($item['expect_log_id_not_empty'])) {
                $page = $memory->query();
                self::assertCount(1, $page['items'], $id . ' 条数');
                self::assertNotSame('', $page['items'][0]->logId, $id . ' 日志 ID 应非空');
            }
            if (isset($item['expect_total_after'])) {
                self::assertSame((int) $item['expect_total_after'], $memory->total(), $id . ' 总数');
            }
        }
    }

    /** 逐条核对**阈值过滤** ✓（F08 ✓）。 */
    public function testThreshold(): void
    {
        foreach ($this->corpus()['threshold_cases'] as $item) {
            $id = $item['id'];
            $memory = new Memory(0, $item['threshold'] ?? '');
            $entry = new Entry();
            $entry->logType = $item['log_type'] ?? '';
            $entry->message = $item['message'] ?? '';
            $entry->logLevel = $item['level'] ?? '';
            $entry->timestamp = 1000;
            $code = $memory->record($entry);
            self::assertSame($item['expect_code'] ?? '', $code, $id . ' 记录码');
            if (isset($item['expect_total_after'])) {
                self::assertSame((int) $item['expect_total_after'], $memory->total(), $id . ' 总数');
            }
        }
    }

    /** 逐条核对**脱敏** ✓（F11 ✓）。 */
    public function testMask(): void
    {
        foreach ($this->corpus()['mask_cases'] as $item) {
            self::assertSame(
                $item['expect_masked'] ?? '',
                Rules::maskValue($item['key'] ?? '', $item['value'] ?? ''),
                $item['id'] . ' 脱敏'
            );
        }
    }

    /** 逐条核对**异常摘要** ✓（F12 ✓）。 */
    public function testTruncate(): void
    {
        foreach ($this->corpus()['truncate_cases'] as $item) {
            $id = $item['id'];
            if (($item['action'] ?? '') === 'no_plain_password') {
                // **明文口令不得出现在日志里** ✓（F18 ✓）
                $plain = new Entry();
                $plain->logType = 'USUAL';
                $plain->message = '登录';
                $plain->data = 'password=s3cret';
                $plain->logLevel = 'INFO';
                $plainMemory = new Memory(0, '');
                $plainMemory->record($plain);
                $page = $plainMemory->query();
                self::assertCount(1, $page['items'], $id . ' 条数');
                self::assertStringNotContainsString('s3cret', $page['items'][0]->data, $id);
                continue;
            }
            if (isset($item['length'])) {
                $stack = str_repeat('x', (int) $item['length']);
                self::assertSame(
                    (int) $item['expect_length'],
                    mb_strlen(Rules::truncateStack($stack)),
                    $id . ' 堆栈长度'
                );
                continue;
            }
            if (isset($item['name_length'])) {
                $name = str_repeat('N', (int) $item['name_length']);
                self::assertSame(
                    (int) $item['expect_name_length'],
                    mb_strlen(Rules::truncateExceptionName($name)),
                    $id . ' 异常名长度'
                );
            }
        }
    }

    /** 逐条核对**查询与分页排序** ✓（F14/F15/F16/F17/F20 ✓）。 */
    public function testQuery(): void
    {
        foreach ($this->corpus()['query_cases'] as $item) {
            $id = $item['id'];
            $memory = new Memory(0, 'TRACE');
            $this->seedRecords($memory);
            switch ($item['action'] ?? '') {
                case 'query_all':
                    $this->assertTotal($id, $item, $memory->query());
                    break;
                case 'query_by_type':
                    $filter = Filter::create();
                    $filter->logType = $item['log_type'] ?? '';
                    $this->assertTotal($id, $item, $memory->query($filter));
                    break;
                case 'query_by_trace':
                    $filter = Filter::create();
                    $filter->traceId = $item['trace_id'] ?? '';
                    $this->assertTotal($id, $item, $memory->query($filter));
                    break;
                case 'query_by_level':
                    $filter = Filter::create();
                    $filter->logLevel = $item['level'] ?? '';
                    $this->assertTotal($id, $item, $memory->query($filter));
                    break;
                case 'query_by_tenant':
                    $filter = Filter::create();
                    $filter->tenantId = $item['tenant_id'] ?? '';
                    $this->assertTotal($id, $item, $memory->query($filter));
                    break;
                case 'query_by_keyword':
                    $filter = Filter::create();
                    $filter->keyword = $item['keyword'] ?? '';
                    $this->assertTotal($id, $item, $memory->query($filter));
                    break;
                case 'query_by_time':
                    $filter = Filter::create();
                    $filter->timeFrom = (int) ($item['time_from'] ?? 0);
                    $filter->timeTo = (int) ($item['time_to'] ?? 0);
                    $this->assertTotal($id, $item, $memory->query($filter));
                    break;
                case 'query_limit':
                    $filter = Filter::create();
                    $filter->limit = (int) ($item['limit'] ?? 0);
                    $filter->offset = (int) ($item['offset'] ?? 0);
                    $page = $memory->query($filter);
                    if (isset($item['expect_limit'])) {
                        self::assertSame((int) $item['expect_limit'], $page['limit'], $id . ' 每页条数');
                    }
                    if (isset($item['expect_offset'])) {
                        self::assertSame((int) $item['expect_offset'], $page['offset'], $id . ' 偏移');
                    }
                    break;
                case 'query_order':
                    $page = $memory->query();
                    self::assertNotEmpty($page['items'], $id . ' 应有结果');
                    self::assertSame(
                        (int) $item['expect_first_timestamp'],
                        $page['items'][0]->timestamp,
                        $id . ' 首条时间'
                    );
                    break;
                case 'capacity_evict':
                    $capped = new Memory((int) $item['capacity'], 'TRACE');
                    foreach ([['a', 1000], ['b', 2000], ['c', 3000]] as [$text, $ts]) {
                        $one = new Entry();
                        $one->logType = 'USUAL';
                        $one->message = $text;
                        $one->timestamp = $ts;
                        $capped->record($one);
                    }
                    $page = $capped->query();
                    $this->assertTotal($id, $item, $page);
                    if (!empty($page['items'])) {
                        self::assertSame(
                            (int) $item['expect_first_timestamp'],
                            $page['items'][0]->timestamp,
                            $id . ' 首条时间'
                        );
                    }
                    break;
                default:
                    self::fail($id . ' 未知 action');
            }
        }
    }

    /** 断言命中总数 ✓。 */
    private function assertTotal(string $id, array $item, array $page): void
    {
        if (isset($item['expect_total'])) {
            self::assertSame((int) $item['expect_total'], $page['total'], $id . ' 总数');
        }
        if (!empty($item['expect_items_empty'])) {
            self::assertSame([], $page['items'], $id . ' 无结果时 items 应为空列表');
        }
    }

    /** 核对**默认值与错误码** ✓（F01/F02/F03/F07/F08/F09/F11/F12/F15/F19/F20 ✓）。 */
    public function testDefaults(): void
    {
        $def = $this->corpus()['defaults_case'];
        self::assertSame($def['default_level'], Rules::DEFAULT_LEVEL);
        self::assertSame($def['default_threshold'], Rules::DEFAULT_THRESHOLD);
        self::assertSame((int) $def['default_limit'], Rules::DEFAULT_LIMIT);
        self::assertSame((int) $def['max_limit'], Rules::MAX_LIMIT);
        self::assertSame((int) $def['max_stack_length'], Rules::MAX_STACK_LENGTH);
        self::assertSame((int) $def['max_exception_name_length'], Rules::MAX_EXCEPTION_NAME_LENGTH);
        self::assertSame($def['mask_placeholder'], Rules::MASK_PLACEHOLDER);
        self::assertSame(count($def['expect_codes']), count(LogCode::CODES));
        foreach ($def['expect_codes'] as $code) {
            self::assertContains($code, LogCode::CODES);
        }
    }
}
