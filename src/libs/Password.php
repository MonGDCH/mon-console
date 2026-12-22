<?php

declare(strict_types=1);

namespace mon\console\libs;

use mon\console\libs\Util;
use mon\console\exception\ConsoleException;

/**
 * 输入密码，隐藏字符
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0
 */
class Password
{
    /**
     * 发起密码输入
     *
     * @param string $tips  提示信息
     * @throws ConsoleException
     * @return string   输入的密码
     */
    public static function interaction(string $tips = 'Enter Password:'): string
    {
        // Windows 下优先使用 PowerShell 安全字符串，输入内容不回显
        if (Util::isWindows()) {
            return self::windowsInteraction($tips);
        }

        // linux通过bash脚本获取输入的密码
        if (Util::bashIsAvailable()) {
            $script = sprintf('read -p %s -s user_input && printf %%s "$user_input"', escapeshellarg($tips));
            // 不去除首尾空白，保留密码中的空格
            $password = Util::execute('bash -c ' . escapeshellarg($script), '', false);
            echo "\n";

            return rtrim($password, "\r\n");
        }

        throw new ConsoleException('Can not invoke bash shell env');
    }

    /**
     * Windows 密码输入
     *
     * @param string $tips  提示信息
     * @throws ConsoleException
     * @return string
     */
    protected static function windowsInteraction(string $tips): string
    {
        // 非交互式输入（管道、重定向）无需隐藏回显，直接读取即可
        if (!defined('STDIN')) {
            return '';
        }

        if (!@stream_isatty(STDIN)) {
            $line = fgets(STDIN);

            return $line === false ? '' : trim($line);
        }

        if (self::powershellIsAvailable()) {
            fwrite(STDOUT, $tips);

            $script = '$s = Read-Host -AsSecureString; $b = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($b)';

            // 不去除首尾空白，保留密码中的空格，仅去掉输出行结束符
            return rtrim(Util::execute('powershell -NoProfile -Command ' . escapeshellarg($script), '', false), "\r\n");
        }

        // 无 PowerShell 时回退到 VBS 弹窗（输入内容明文可见）
        $vbScript = self::getTempDir() . DIRECTORY_SEPARATOR . uniqid('mon_password_', true) . '.vbs';
        $content = 'WScript.Echo InputBox("' . str_replace(['"', "\r", "\n"], ['""', ' ', ' '], $tips) . '", "Password", "")';
        if (false === @file_put_contents($vbScript, $content)) {
            throw new ConsoleException('Can not create password prompt script');
        }

        try {
            return Util::execute('cscript //nologo ' . escapeshellarg($vbScript));
        } finally {
            @unlink($vbScript);
        }
    }

    /**
     * PowerShell 是否可用
     *
     * @return boolean
     */
    protected static function powershellIsAvailable(): bool
    {
        static $available = null;
        if ($available !== null) {
            return $available;
        }

        if (!function_exists('exec')) {
            return $available = false;
        }

        $output = [];
        exec('where powershell 2>NUL', $output, $code);

        return $available = $code === 0;
    }

    /**
     * 获取临时文件目录
     *
     * @return string
     */
    public static function getTempDir(): string
    {
        if (function_exists('sys_get_temp_dir')) {
            $tmp = sys_get_temp_dir();
        } elseif (!empty($_SERVER['TMP'])) {
            $tmp = $_SERVER['TMP'];
        } elseif (!empty($_SERVER['TEMP'])) {
            $tmp = $_SERVER['TEMP'];
        } elseif (!empty($_SERVER['TMPDIR'])) {
            $tmp = $_SERVER['TMPDIR'];
        } else {
            $tmp = getcwd();
        }

        return $tmp;
    }
}
