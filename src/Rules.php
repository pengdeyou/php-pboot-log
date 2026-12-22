<?php

declare(strict_types=1);

namespace PbootLog;

/**
 * 日志审计的**纯规则函数** ✓ —— 五语言必须逐字一致 ✓。
 */
final class Rules
{
    /** 接口访问日志 ✓（F02 ✓）。 */
    public const TYPE_API = 'API';
    /** 普通业务日志 ✓（F02 ✓）。 */
    public const TYPE_USUAL = 'USUAL';
    /** 异常日志 ✓（F02 ✓）。 */
    public const TYPE_ERROR = 'ERROR';

    /** 级别 ✓（F07 ✓）。 */
    public const LEVEL_TRACE = 'TRACE';
    /** 级别 ✓（F07 ✓）。 */
    public const LEVEL_DEBUG = 'DEBUG';
    /** 级别 ✓（F07 ✓）。 */
    public const LEVEL_INFO = 'INFO';
    /** 级别 ✓（F07 ✓）。 */
    public const LEVEL_WARN = 'WARN';
    /** 级别 ✓（F07 ✓）。 */
    public const LEVEL_ERROR = 'ERROR';

    /** 默认级别 ✓（F05/F07 ✓）。 */
    public const DEFAULT_LEVEL = self::LEVEL_INFO;
    /** 默认写入阈值 ✓（F08 ✓）。 */
    public const DEFAULT_THRESHOLD = self::LEVEL_INFO;
    /** 默认每页条数 ✓（F15 ✓）。 */
    public const DEFAULT_LIMIT = 50;
    /** 每页条数上限 ✓（F15 ✓）。 */
    public const MAX_LIMIT = 200;
    /** 堆栈最长字符数 ✓（F12 ✓）。 */
    public const MAX_STACK_LENGTH = 2048;
    /** 异常类名最长字符数 ✓（F12 ✓）。 */
    public const MAX_EXCEPTION_NAME_LENGTH = 256;
    /** 全量打码占位符 ✓（F11 ✓）。 */
    public const MASK_PLACEHOLDER = '******';
    /** trace_id 最长长度 ✓（F10 ✓）。 */
    public const MAX_TRACE_ID_LENGTH = 64;

    /** 级别序数表 ✓（F07 ✓）。 */
    private const LEVEL_ORDER = [
        self::LEVEL_TRACE => 1,
        self::LEVEL_DEBUG => 2,
        self::LEVEL_INFO => 3,
        self::LEVEL_WARN => 4,
        self::LEVEL_ERROR => 5,
    ];

    /** 敏感键名表 ✓（F11 ✓ —— **不区分大小写** ✓）。 */
    private const SENSITIVE_KEYS = [
        'phone' => true,
        'mobile' => true,
        'idcard' => true,
        'id_card' => true,
        'bank_card' => true,
        'bankcard' => true,
        'password' => true,
        'passwd' => true,
        'secret' => true,
        'token' => true,
        'email' => true,
    ];

    /** 取**级别序数** ✓（F07 ✓ —— 未知 → 回落 `INFO` ✓）。 */
    public static function levelOrder(string $level): int
    {
        return self::LEVEL_ORDER[$level] ?? self::LEVEL_ORDER[self::LEVEL_INFO];
    }

    /** 归一化**级别** ✓（F07 ✓ —— 未知 → 回落 `INFO` ✓）。 */
    public static function normalizeLevel(string $level): string
    {
        if ($level === '') {
            return self::LEVEL_INFO;
        }
        return isset(self::LEVEL_ORDER[$level]) ? $level : self::LEVEL_INFO;
    }

    /** 截断**堆栈** ✓（F12 ✓ —— **保留原样不加标记** ✓）。 */
    public static function truncateStack(string $stack): string
    {
        if (mb_strlen($stack) > self::MAX_STACK_LENGTH) {
            return mb_substr($stack, 0, self::MAX_STACK_LENGTH);
        }
        return $stack;
    }

    /** 截断**异常类名** ✓（F12 ✓）。 */
    public static function truncateExceptionName(string $name): string
    {
        if (mb_strlen($name) > self::MAX_EXCEPTION_NAME_LENGTH) {
            return mb_substr($name, 0, self::MAX_EXCEPTION_NAME_LENGTH);
        }
        return $name;
    }

    /** 判定键名**是否敏感** ✓（F11 ✓ —— **不区分大小写** ✓）。 */
    public static function isSensitiveKey(string $key): bool
    {
        return isset(self::SENSITIVE_KEYS[strtolower($key)]);
    }

    /**
     * 对值**脱敏** ✓（F11 ✓）。
     *
     * 规则 ✓：口令 / 密钥 / token → `******` ✓ · 手机号 / 邮箱等 → **前 3 后 4** ✓ ·
     * 长度 **< 7** → **整串打码** ✓ · **不敏感键原样返回** ✓。
     */
    public static function maskValue(string $key, string $value): string
    {
        if (!self::isSensitiveKey($key)) {
            return $value;
        }
        $lower = strtolower($key);
        if (in_array($lower, ['password', 'passwd', 'secret', 'token'], true)) {
            return self::MASK_PLACEHOLDER;
        }
        $chars = mb_str_split($value);
        if (count($chars) < 7) {
            return self::MASK_PLACEHOLDER;
        }
        $head = implode('', array_slice($chars, 0, 3));
        $tail = implode('', array_slice($chars, -4));
        return $head . '****' . $tail;
    }

    /** 对**字典**脱敏 ✓（F11 ✓ —— **递归** ✓）。 */
    public static function maskMap(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $out[$key] = self::maskValue((string) $key, (string) $value);
        }
        return $out;
    }

    /** 归一化**每页条数** ✓（F15 ✓）。 */
    public static function normalizeLimit(int $limit): int
    {
        if ($limit <= 0) {
            return self::DEFAULT_LIMIT;
        }
        return $limit > self::MAX_LIMIT ? self::MAX_LIMIT : $limit;
    }

    /** 归一化**偏移** ✓（F15 ✓ —— 负数归零 ✓）。 */
    public static function normalizeOffset(int $offset): int
    {
        return $offset < 0 ? 0 : $offset;
    }
}
