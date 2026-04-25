<?php

namespace app\screen\controller;

use app\BaseController;
use app\screen\service\ScreenDatasourceService;
use app\screen\service\ScreenReportService;
use think\facade\View;

/**
 * 数据大屏前台展示
 */
class Viewer extends BaseController
{
    public function index()
    {
        View::assign('report_code', input('code', 'demo', 'trim'));
        View::engine()->layout(false);
        return View::fetch('index');
    }

    public function report()
    {
        $code = input('code', 'demo', 'trim');
        return json(ScreenReportService::getInstance()->getByCode($code, true));
    }

    public function data()
    {
        $sourceCode = input('source_code', 'mock', 'trim');
        return json(ScreenDatasourceService::getInstance()->fetchData($sourceCode));
    }
}
