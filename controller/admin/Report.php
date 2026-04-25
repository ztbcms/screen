<?php

namespace app\screen\controller\admin;

use app\common\controller\AdminController;
use app\screen\service\ScreenDatasourceService;
use app\screen\service\ScreenReportService;
use think\facade\Request;
use think\facade\View;

/**
 * 数据大屏管理
 */
class Report extends AdminController
{
    public $noNeedPermission = ['getList', 'getDetail'];

    public function index()
    {
        $action = input('_action', '', 'trim');
        if (Request::isGet() && $action === 'getList') {
            return $this->getList();
        }
        return View::fetch('index');
    }

    public function getList()
    {
        $params = [
            'keyword' => input('keyword', '', 'trim'),
            'status' => input('status', '', 'trim'),
        ];
        $page = input('page', 1, 'intval');
        $limit = input('limit', 20, 'intval');
        return json(ScreenReportService::getInstance()->getList($params, $page, $limit));
    }

    public function add()
    {
        if (Request::isPost()) {
            return $this->save();
        }
        View::assign('report_id', 0);
        View::assign('default_config', json_encode(ScreenReportService::getInstance()->getDefaultConfig(), JSON_UNESCAPED_UNICODE));
        return View::fetch('editor');
    }

    public function edit()
    {
        if (Request::isPost()) {
            return $this->save();
        }
        $reportId = input('report_id', 0, 'intval');
        $action = input('_action', '', 'trim');
        if ($action === 'getDetail') {
            return $this->getDetail($reportId);
        }
        View::assign('report_id', $reportId);
        View::assign('default_config', json_encode(ScreenReportService::getInstance()->getDefaultConfig(), JSON_UNESCAPED_UNICODE));
        return View::fetch('editor');
    }

    public function getDetail($reportId = 0)
    {
        $reportId = $reportId ?: input('report_id', 0, 'intval');
        return json(ScreenReportService::getInstance()->getDetail($reportId));
    }

    public function save()
    {
        $data = input('post.');
        return json(ScreenReportService::getInstance()->save($data));
    }

    public function delete()
    {
        $reportId = input('report_id', 0, 'intval');
        return json(ScreenReportService::getInstance()->delete($reportId));
    }

    public function getDatasourceList()
    {
        return json(ScreenDatasourceService::getInstance()->getEnabledList());
    }
}
