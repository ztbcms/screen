<?php

namespace app\screen\controller\admin;

use app\common\controller\AdminController;
use app\screen\service\ScreenDatasourceService;
use think\facade\Request;
use think\facade\View;

/**
 * 数据大屏数据源管理
 */
class Datasource extends AdminController
{
    public $noNeedPermission = ['getList', 'getDetail', 'test'];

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
        return json(ScreenDatasourceService::getInstance()->getList($params, $page, $limit));
    }

    public function add()
    {
        if (Request::isPost()) {
            return $this->save();
        }
        View::assign('source_id', 0);
        return View::fetch('edit');
    }

    public function edit()
    {
        if (Request::isPost()) {
            return $this->save();
        }
        $sourceId = input('source_id', 0, 'intval');
        $action = input('_action', '', 'trim');
        if ($action === 'getDetail') {
            return $this->getDetail($sourceId);
        }
        View::assign('source_id', $sourceId);
        return View::fetch('edit');
    }

    public function getDetail($sourceId = 0)
    {
        $sourceId = $sourceId ?: input('source_id', 0, 'intval');
        return json(ScreenDatasourceService::getInstance()->getDetail($sourceId));
    }

    public function save()
    {
        $data = input('post.');
        return json(ScreenDatasourceService::getInstance()->save($data));
    }

    public function delete()
    {
        $sourceId = input('source_id', 0, 'intval');
        return json(ScreenDatasourceService::getInstance()->delete($sourceId));
    }

    public function test()
    {
        $sourceCode = input('source_code', '', 'trim');
        return json(ScreenDatasourceService::getInstance()->fetchData($sourceCode));
    }
}
