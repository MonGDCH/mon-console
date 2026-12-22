<?php

declare(strict_types=1);

namespace mon\console\libs;

/**
 * 解析类库
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.1   优化代码 2022-07-18
 */
final class Parse
{
    /**
     * 定义boolean值对照
     */
    const TRUE_WORDS = '|on|yes|true|';
    const FALSE_WORDS = '|off|no|false|';

    /**
     * 解析argv参数
     *
     * @param  array  $data 请求参数
     * @return array
     */
    public static function parseArgv(array $data): array
    {
        $args = $short_opts = $long_opts = [];
        $isCommand = true;
        $command = null;
        while (null !== $token = array_shift($data)) {
            $token = (string) $token;

            // 第一个标签为指令
            if ($isCommand) {
                $command = $token;
                $isCommand = false;
                continue;
            }

            // -- 之后的内容全部作为参数
            if ($token === '--') {
                foreach ($data as $value) {
                    $args[] = $value;
                }
                break;
            }

            // 忽略空参数与单独的分隔符
            if ($token === '' || $token === '-') {
                continue;
            }

            // 处理options
            if ($token[0] === '-') {
                $isLong = isset($token[1]) && $token[1] === '-';
                $option = substr($token, $isLong ? 2 : 1);
                $value = 'true';

                if ($option === '') {
                    continue;
                }

                // 长标签处理
                if ($isLong) {
                    // --option=value 或 --option:value
                    if (strpos($option, '=') !== false) {
                        list($option, $value) = explode('=', $option, 2);
                    } elseif (strpos($option, ':') !== false) {
                        list($option, $value) = explode(':', $option, 2);
                    }

                    if ($option !== '') {
                        $long_opts[$option] = self::parseBool($value);
                    }
                }
                // 短标签处理
                elseif (strpos($option, ':') !== false) {
                    // -o:value
                    list($option, $value) = explode(':', $option, 2);
                    if ($option !== '') {
                        $short_opts[$option] = self::parseBool($value);
                    }
                } elseif (strlen($option) > 1) {
                    // -abc 拆分为 a、b、c 三个短标签
                    foreach (str_split($option) as $char) {
                        $short_opts[$char] = true;
                    }
                } else {
                    $short_opts[$option] = true;
                }
            } else {
                // 处理参数，仅合法标识符才按 name:value 解析，避免 URL、路径被误判
                if (self::isNamedArgument($token)) {
                    list($name, $value) = explode(':', $token, 2);
                    $args[$name] = self::parseBool($value);
                } else {
                    $args[] = $token;
                }
            }
        }

        return [$command, $args, $short_opts, $long_opts];
    }

    /**
     * 判断参数是否为 name:value 形式的命名参数
     *
     * 排除 http://host、C:\path、C:/path 等 URL 与路径形态，避免位置参数被错误拆分
     *
     * @param string $token 参数
     * @return boolean
     */
    public static function isNamedArgument(string $token): bool
    {
        if (strpos($token, ':') === false) {
            return false;
        }

        list($name, $value) = explode(':', $token, 2);

        // 参数名必须是合法标识符
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_.-]*$/', $name)) {
            return false;
        }

        // URL 协议：http://host
        if (substr($value, 0, 2) === '//') {
            return false;
        }

        // 单字母盘符路径：C:\path、C:/path
        if (strlen($name) === 1 && $value !== '' && ($value[0] === '/' || $value[0] === '\\')) {
            return false;
        }

        return true;
    }

    /**
     * 解析转义boolean值
     *
     * @param string $val
     * @return boolean|string
     */
    public static function parseBool(string $val)
    {
        $sVal = strtolower($val);
        if (false !== strpos(self::TRUE_WORDS, "|{$sVal}|")) {
            return true;
        }
        if (false !== strpos(self::FALSE_WORDS, "|{$sVal}|")) {
            return false;
        }
        // 默认返回原值
        return $val;
    }
}
