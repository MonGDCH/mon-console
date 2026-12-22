<?php

declare(strict_types=1);

namespace mon\console\libs;

use mon\console\libs\Util;
use mon\console\libs\Show;
use mon\console\libs\StrBuffer;

/**
 * 控制台表格库
 *
 * @author Mon <985558837@qq.com>
 * @version 1.0.0
 */
class Table
{
    /**
     * 表格数据信息展示
     *
     * @param  array $data
     * @param  string $title
     * @param  array $opts
     * @example
     * ```
     * $data = [
     *  [ col1 => value1, col2 => value2, col3 => value3, ... ], // first row
     *  [ col1 => value4, col2 => value5, col3 => value6, ... ], // second row
     *  ... ...
     * ];
     * Table::create($data, 'a table');
     *
     * // use custom head
     * $data = [
     *  [ value1, value2, value3, ... ], // first row
     *  [ value4, value5, value6, ... ], // second row
     *  ... ...
     * ];
     * $opts = [
     *   'showBorder' => true,
     *   'columns' => [col1, col2, col3, ...]
     * ];
     * Table::create($data, 'a table', $opts);
     * ```
     * @return integer
     */
    public static function create(array $data, string $title = 'Data Table', array $opts = []): int
    {
        if (!$data) {
            return -404;
        }

        $buf = new StrBuffer();
        $opts = array_merge([
            'showBorder' => true,
            'leftIndent' => '  ',
            'titlePos' => 'l',
            'titleStyle' => 'bold',
            'headStyle' => 'comment',
            'headBorderChar' => '=',
            'bodyStyle' => '',
            'rowBorderChar' => '-',
            'colBorderChar' => '|',
            'columns' => [],
        ], $opts);

        $hasHead = false;
        $rowIndex = 0;
        $head = [];
        $tableHead = $opts['columns'];
        $leftIndent = $opts['leftIndent'];
        $showBorder = $opts['showBorder'];
        $rowBorderChar = $opts['rowBorderChar'];
        $colBorderChar = $opts['colBorderChar'];

        $info = [
            'rowCount' => count($data),
            'columnCount' => 0,     // 表中有多少列
            'columnMaxWidth' => [], // 表列最大数
            'tableWidth' => 0,      // 表格宽度
        ];

        // 解析表格数据
        foreach ($data as $row) {
            $row = (array) $row;

            if ($rowIndex === 0) {
                $head = array_values($tableHead ?: array_keys($row));
                foreach ($head as $index => $name) {
                    if (is_string($name)) {
                        $hasHead = true;
                    }

                    $info['columnMaxWidth'][$index] = self::visibleWidth(self::cellToString($name));
                }
            }

            $colIndex = 0;

            // 按表头顺序取值，避免关联数组行键顺序不同导致数据错位
            foreach (self::rowValues($row, $head) as $value) {
                $value = self::cellToString($value);

                if (isset($info['columnMaxWidth'][$colIndex])) {
                    $colWidth = self::visibleWidth($value);

                    if ($colWidth > $info['columnMaxWidth'][$colIndex]) {
                        $info['columnMaxWidth'][$colIndex] = $colWidth;
                    }
                } else {
                    $info['columnMaxWidth'][$colIndex] = self::visibleWidth($value);
                }

                $colIndex++;
            }

            $rowIndex++;
        }

        $info['columnCount'] = count($info['columnMaxWidth']);
        $tableWidth = $info['tableWidth'] = array_sum($info['columnMaxWidth']);
        $columnCount = $info['columnCount'];

        if ($title) {
            $tStyle = $opts['titleStyle'] ?: 'bold';
            $title = ucwords(trim($title));
            $titleLength = self::strWidth($title);
            $len = ceil($tableWidth / 2) - ceil($titleLength / 2) + ($columnCount * 2);
            $indentSpace = str_repeat(' ', max((int) $len, 0));
            $buf->write("{$leftIndent}{$indentSpace}<$tStyle>{$title}</$tStyle>\n");
        }

        $border = $leftIndent . str_pad($rowBorderChar, $tableWidth + ($columnCount * 3) + 2, $rowBorderChar);

        if ($showBorder) {
            $buf->write($border . "\n");
        } else {
            $colBorderChar = '';
        }

        if ($hasHead) {
            $headStr = "{$leftIndent}{$colBorderChar} ";

            for ($colIndex = 0; $colIndex < $columnCount; $colIndex++) {
                $colMaxWidth = $info['columnMaxWidth'][$colIndex];
                $name = self::padRight(self::cellToString($head[$colIndex] ?? ''), $colMaxWidth);
                $name = Util::wrapTag($name, $opts['headStyle']);
                $headStr .= " {$name} {$colBorderChar}";
            }

            $buf->write($headStr . "\n");

            if ($headBorderChar = $opts['headBorderChar']) {
                $headBorder = $leftIndent . str_pad($headBorderChar, $tableWidth + ($columnCount * 3) + 2, $headBorderChar);
                $buf->write($headBorder . "\n");
            }
        }

        foreach ($data as $row) {
            $rowStr = "{$leftIndent}{$colBorderChar} ";
            $values = self::rowValues((array) $row, $head);

            for ($colIndex = 0; $colIndex < $columnCount; $colIndex++) {
                $colMaxWidth = $info['columnMaxWidth'][$colIndex];
                $value = self::padRight(self::cellToString($values[$colIndex] ?? ''), $colMaxWidth);
                $value = Util::wrapTag($value, $opts['bodyStyle']);
                $rowStr .= " {$value} {$colBorderChar}";
            }

            $buf->write($rowStr . "\n");
        }

        if ($showBorder) {
            $buf->write($border . "\n");
        }

        Show::write($buf);
        return 0;
    }

    /**
     * 按表头顺序提取一行的数据
     *
     * 关联数组行按键取值，保证列顺序与表头一致；索引数组行按位置取值
     *
     * @param array $row  行数据
     * @param array $head 表头
     * @return array
     */
    private static function rowValues(array $row, array $head): array
    {
        $keys = array_keys($row);
        $isList = $keys === ($row ? range(0, count($row) - 1) : []);
        $values = array_values($row);
        $result = [];

        foreach ($head as $index => $key) {
            if (array_key_exists($key, $row)) {
                $result[$index] = $row[$key];
            } elseif ($isList) {
                $result[$index] = $values[$index] ?? '';
            } else {
                $result[$index] = '';
            }
        }

        return $result;
    }

    /**
     * 字符串显示宽度（中文、全角字符按 2 计）
     *
     * @param string $string
     * @return integer
     */
    private static function strWidth(string $string): int
    {
        return mb_strwidth($string, 'UTF-8');
    }

    /**
     * 字符串可视宽度（忽略颜色标签）
     *
     * @param string $string
     * @return integer
     */
    private static function visibleWidth(string $string): int
    {
        return self::strWidth(strip_tags($string));
    }

    /**
     * 按显示宽度右填充空格
     *
     * @param string $string
     * @param integer $width
     * @return string
     */
    private static function padRight(string $string, int $width): string
    {
        $length = self::visibleWidth($string);

        return $length >= $width ? $string : $string . str_repeat(' ', $width - $length);
    }

    /**
     * 单元格内容转字符串
     *
     * @param mixed $value  单元格值
     * @return string
     */
    private static function cellToString($value): string
    {
        if (is_bool($value)) {
            return $value ? '(true)' : '(false)';
        }

        if (is_null($value) || is_scalar($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (is_object($value) && method_exists($value, '__toString')) {
            return (string) $value;
        }

        return gettype($value);
    }
}
