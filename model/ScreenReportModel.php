<?php

namespace app\screen\model;

use think\Model;

/**
 * 数据大屏报表模型
 */
class ScreenReportModel extends Model
{
    protected $name = 'screen_report';
    protected $pk = 'report_id';
    protected $autoWriteTimestamp = true;
}
