<?php

declare(strict_types=1);

namespace PbootLog;

/**
 * 日志审计的**统一错误码** ✓（F19 ✓）。
 *
 * 业务层只认这套码 ✓ —— 字符串值**跨语言完全一致** ✓（大写下划线 ✓）。
 */
final class LogCode
{
    /** 通过 ✓（F19/F20 ✓）。 */
    public const OK = 'OK';
    /** 参数不合法 ✓（F19 ✓）。 */
    public const INVALID_PARAM = 'INVALID_PARAM';
    /** 日志级别非法 ✓（F19 ✓ —— **实际回落 `INFO`** ✓ 不报此码 ✓）。 */
    public const INVALID_LEVEL = 'INVALID_LEVEL';
    /** 内容被截断 ✓（F19 ✓）。 */
    public const TRUNCATED = 'TRUNCATED';
    /** 日志后端不可用 ✓（F19 ✓ —— **网络类一律这里** ✓）。 */
    public const UNAVAILABLE = 'UNAVAILABLE';
    /** 其他未分类 ✓（F19 ✓）。 */
    public const INTERNAL = 'INTERNAL';

    /** 全部统一错误码 ✓（F19 ✓ —— 集合跨语言一致 ✓）。 */
    public const CODES = [
        self::OK,
        self::INVALID_PARAM,
        self::INVALID_LEVEL,
        self::TRUNCATED,
        self::UNAVAILABLE,
        self::INTERNAL,
    ];
}
