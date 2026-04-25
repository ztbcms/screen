<?php

namespace app\screen\model;

use think\Model;

/**
 * 数据大屏数据源模型
 */
class ScreenDatasourceModel extends Model
{
    protected $name = 'screen_datasource';
    protected $pk = 'source_id';
    protected $autoWriteTimestamp = true;
}
