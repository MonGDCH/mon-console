<?php

declare(strict_types=1);

namespace mon\console;

use STDERR;
use mon\console\libs\Show;
use mon\console\libs\Table;
use mon\console\libs\Style;
use mon\console\libs\Util;
use mon\console\libs\Spinner;

/**
 * 输出操作类
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0
 */
class Output
{
    // 颜色常量
    const RESET = "\033[0m";
    const ERROR = "\033[31m";
    const SUCCESS = "\033[32m";
    const WARNING = "\033[33m";
    const INFO = "\033[34m";
    /** @deprecated 使用 ERROR */
    const ERRPR = self::ERROR;
    /** @deprecated 使用 WARNING */
    const WARING = self::WARNING;

    /**
     * 单例实体
     *
     * @var Output
     */
    protected static $instance = null;

    /**
     * 错误输出流
     *
     * @var resource
     */
    protected $errorStream = STDERR;

    /**
     * 获取实例
     *
     * @return Output
     */
    public static function instance(): Output
    {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 开启Buffer
     *
     * @return void
     */
    public function startBuffer()
    {
        Show::startBuffer();
    }

    /**
     * 清空Buffer
     *
     * @return void
     */
    public function clearBuffer()
    {
        Show::clearBuffer();
    }

    /**
     * 关闭Buffer
     *
     * @param  boolean $flush 是否刷新
     * @param  boolean $nl    是否换行
     * @param  boolean $quit  是否退出
     * @return void
     */
    public function stopBuffer(bool $flush = true, bool $nl = false, bool $quit = false)
    {
        Show::stopBuffer($flush, $nl, $quit);
    }

    /**
     * 输出Buffer
     *
     * @param  boolean $nl   是否换行
     * @param  boolean $quit 是否退出
     * @return void
     */
    public function flush(bool $nl = false, bool $quit = false)
    {
        $this->stopBuffer(true, $nl, $quit);
    }

    /**
     * 输出错误信息
     *
     * @param  string  $text 错误信息
     * @param  boolean $nl   是否换行
     * @return integer
     */
    public function error(string $text = '', bool $nl = true): int
    {
        // 与 write() 保持一致：含颜色标签时渲染标签，否则整段染红
        if (preg_match(Style::COLOR_TAG, $text)) {
            $text = Style::renderColor($text);
        } else {
            $text = Style::color($text, 'red');
        }

        fwrite($this->errorStream, $text . ($nl ? "\n" : ''));

        return 0;
    }

    /**
     * 写入
     * 
     * @param  string  $messages 写入内容
     * @param  boolean $nl       是否换行
     * @param  boolean $quit     是否退出
     * @return integer
     */
    public function write(string $messages, bool $nl = true, bool $quit = false): int
    {
        return Show::write($messages, $nl, $quit, true);
    }

    /**
     * 块状文本
     *
     * @param string $messages  内容
     * @param string $type      样式
     * @param boolean $quit     是否退出
     * @return integer
     */
    public function block(string $messages, string $type = 'INFO', bool $quit = false): int
    {
        return Show::block($messages, $type, $quit);
    }

    /**
     * 分割线
     * 
     * @param string $title     标题
     * @param string $char      分割符
     * @param integer $width    宽度
     * @return integer
     */
    public function splitLine(string $title = '', string $char = '-', int $width = 0): int
    {
        return Show::splitLine($title, $char, $width);
    }

    /**
     * 列表
     *
     * @param  array       $data        一维数组
     * @param  string      $title       标题
     * @param  boolean     $sequence    是否是有序列表
     * @param  array       $opts        额外配置参数
     * @return integer
     */
    public function dataList(array $data, string $title = '', bool $sequence = false, array $opts = []): int
    {
        return Show::dataList($data, $title, $sequence, $opts);
    }

    /**
     * 表格
     *
     * @param  array  $data  二维数组
     * @param  string $title 表标题
     * @param  array  $columns 表列名称
     * @return integer
     */
    public function table(array $data, string $title = 'Data Table', array $columns = []): int
    {
        $status = Table::create($data, $title, ['columns' => $columns]);
        if ($status === -404) {
            return $this->write(Util::wrapTag('No data to display.', 'comment'));
        }

        return $status;
    }

    /**
     * json输出
     *
     * @param array $data       数据
     * @param boolean $echo     是否输出
     * @param integer $flags    json_encode参数
     * @return integer|string
     */
    public function json(array $data, bool $echo = true, $flags = JSON_UNESCAPED_UNICODE)
    {
        $string = json_encode($data, $flags);

        if ($echo) {
            return Show::write($string);
        }

        return $string;
    }

    /**
     * dump打印数据
     *
     * @param mixed $args   数据集
     * @return integer
     */
    public function dump(...$args): int
    {
        ob_start();
        var_dump(...$args);
        $string = ob_get_clean();

        return Show::write(preg_replace("/=>\n\s+/", '=> ', trim($string)));
    }

    /**
     * 开始渲染loading
     *
     * @return void
     */
    public function spinBegin(): void
    {
        Spinner::instance()->begin();
    }

    /**
     * 开始渲染loading（旧方法名，兼容保留）
     *
     * @deprecated 使用 spinBegin()
     * @return void
     */
    public function spinBegiin(): void
    {
        $this->spinBegin();
    }

    /**
     * 渲染loading
     *
     * @return void
     */
    public function spin(): void
    {
        Spinner::instance()->spin();
    }

    /**
     * 渲染loading结束
     *
     * @return void
     */
    public function spinEnd(): void
    {
        Spinner::instance()->end();
    }
}
