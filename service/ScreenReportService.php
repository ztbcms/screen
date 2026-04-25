<?php

namespace app\screen\service;

use app\common\service\BaseService;
use app\screen\model\ScreenReportModel;

/**
 * 数据大屏报表服务
 */
class ScreenReportService extends BaseService
{
    public static function getInstance()
    {
        static $instance = null;
        if (empty($instance)) {
            $instance = new self();
        }
        return $instance;
    }

    public function getList($params = [], $page = 1, $limit = 20)
    {
        $query = ScreenReportModel::where([]);
        if (!empty($params['keyword'])) {
            $query->whereLike('title|report_code', '%' . $params['keyword'] . '%');
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', intval($params['status']));
        }

        $total = $query->count();
        $items = $query->order('sort desc, report_id desc')
            ->page($page, $limit)
            ->select()
            ->toArray();
        foreach ($items as &$item) {
            $item['viewer_url'] = (string) url('/screen/viewer/index', ['code' => $item['report_code']]);
        }

        return self::createReturnList(true, $items, $page, $limit, $total, ceil($total / $limit));
    }

    public function getDetail($reportId)
    {
        $report = ScreenReportModel::where('report_id', intval($reportId))->findOrEmpty();
        if ($report->isEmpty()) {
            return self::createReturn(false, null, '大屏不存在');
        }
        return self::createReturn(true, $this->formatReport($report->toArray()));
    }

    public function getByCode($reportCode, $onlyPublished = true)
    {
        if ($reportCode === 'demo') {
            return self::createReturn(true, $this->getDemoReport());
        }

        try {
            $query = ScreenReportModel::where('report_code', trim($reportCode));
            if ($onlyPublished) {
                $query->where('status', 1);
            }
            $report = $query->findOrEmpty();
        } catch (\Exception $e) {
            return self::createReturn(false, null, '大屏不存在或未发布');
        }
        if ($report->isEmpty()) {
            return self::createReturn(false, null, '大屏不存在或未发布');
        }
        return self::createReturn(true, $this->formatReport($report->toArray()));
    }

    public function save($data)
    {
        $reportId = intval($data['report_id'] ?? 0);
        $title = trim($data['title'] ?? '');
        $reportCode = trim($data['report_code'] ?? '');
        $description = trim($data['description'] ?? '');
        $config = $data['config'] ?? '';
        $status = intval($data['status'] ?? 1);
        $sort = intval($data['sort'] ?? 0);

        if ($title === '') {
            return self::createReturn(false, null, '请输入大屏名称');
        }
        if ($reportCode === '') {
            $reportCode = $this->makeReportCode();
        }
        if (!preg_match('/^[a-zA-Z0-9_-]{2,64}$/', $reportCode)) {
            return self::createReturn(false, null, '大屏编码只允许字母、数字、中划线和下划线');
        }
        $existsQuery = ScreenReportModel::where('report_code', $reportCode);
        if ($reportId > 0) {
            $existsQuery->where('report_id', '<>', $reportId);
        }
        if ($existsQuery->count() > 0) {
            return self::createReturn(false, null, '大屏编码已存在');
        }
        if (is_array($config)) {
            $config = json_encode($config, JSON_UNESCAPED_UNICODE);
        }
        $configData = json_decode($config, true);
        if (!is_array($configData)) {
            return self::createReturn(false, null, '大屏配置格式不正确');
        }

        $saveData = [
            'title'       => $title,
            'report_code' => $reportCode,
            'description' => $description,
            'config'      => json_encode($configData, JSON_UNESCAPED_UNICODE),
            'status'      => $status ? 1 : 0,
            'sort'        => $sort,
        ];

        if ($reportId > 0) {
            $report = ScreenReportModel::where('report_id', $reportId)->findOrEmpty();
            if ($report->isEmpty()) {
                return self::createReturn(false, null, '大屏不存在');
            }
            $report->save($saveData);
        } else {
            $report = ScreenReportModel::create($saveData);
            $reportId = $report->report_id;
        }

        return $this->getDetail($reportId);
    }

    public function delete($reportId)
    {
        $report = ScreenReportModel::where('report_id', intval($reportId))->findOrEmpty();
        if ($report->isEmpty()) {
            return self::createReturn(false, null, '大屏不存在');
        }
        $report->delete();
        return self::createReturn(true, null, '删除成功');
    }

    public function getDefaultConfig()
    {
        return [
            'width'      => 1920,
            'height'     => 1080,
            'background' => '#07111f',
            'backgroundImage' => '',
            'backgroundSize'  => 'cover',
            'components' => [
                [
                    'id' => 'title_' . time(),
                    'type' => 'text',
                    'textMode' => 'normal',
                    'title' => '智慧运营数据中心',
                    'x' => 620,
                    'y' => 28,
                    'w' => 680,
                    'h' => 74,
                    'style' => ['fontSize' => 38, 'color' => '#e8f8ff', 'align' => 'center'],
                    'data' => ['mode' => 'normal', 'text' => '智慧运营数据中心', 'format' => 'YYYY-MM-DD HH:mm:ss'],
                ],
                [
                    'id' => 'time_' . time(),
                    'type' => 'text',
                    'textMode' => 'time',
                    'title' => '当前时间',
                    'x' => 1340,
                    'y' => 36,
                    'w' => 320,
                    'h' => 48,
                    'style' => ['fontSize' => 24, 'color' => '#9bdfff', 'align' => 'center'],
                    'data' => ['mode' => 'time', 'text' => '', 'format' => 'YYYY-MM-DD HH:mm:ss'],
                ],
                [
                    'id' => 'notice_' . time(),
                    'type' => 'text',
                    'textMode' => 'scroll',
                    'title' => '滚动公告',
                    'x' => 72,
                    'y' => 910,
                    'w' => 1768,
                    'h' => 58,
                    'style' => ['fontSize' => 24, 'color' => '#f8c14a', 'align' => 'left'],
                    'data' => ['mode' => 'scroll', 'text' => '系统运行稳定，核心指标实时更新中，数据刷新频率 30 秒。', 'format' => 'YYYY-MM-DD HH:mm:ss'],
                ],
                [
                    'id' => 'stat_' . time(),
                    'type' => 'stat',
                    'title' => '今日访问量',
                    'x' => 72,
                    'y' => 140,
                    'w' => 360,
                    'h' => 160,
                    'style' => ['color' => '#36d4ff'],
                    'data' => ['value' => 128602, 'unit' => '次', 'trend' => '+12.8%'],
                ],
                [
                    'id' => 'bar_' . time(),
                    'type' => 'bar',
                    'title' => '业务量排行',
                    'x' => 72,
                    'y' => 340,
                    'w' => 540,
                    'h' => 320,
                    'style' => ['color' => '#30d7a2'],
                    'data' => $this->getSampleItems(),
                ],
                [
                    'id' => 'line_' . time(),
                    'type' => 'line',
                    'title' => '实时趋势',
                    'x' => 690,
                    'y' => 140,
                    'w' => 560,
                    'h' => 320,
                    'style' => ['color' => '#f8c14a'],
                    'data' => ['items' => $this->getTrendItems()],
                ],
                [
                    'id' => 'pie_' . time(),
                    'type' => 'pie',
                    'title' => '来源占比',
                    'x' => 1320,
                    'y' => 140,
                    'w' => 520,
                    'h' => 320,
                    'style' => ['color' => '#36d4ff'],
                    'data' => $this->getSampleItems(),
                ],
                [
                    'id' => 'table_' . time(),
                    'type' => 'table',
                    'title' => '最新动态',
                    'x' => 690,
                    'y' => 520,
                    'w' => 1150,
                    'h' => 360,
                    'style' => ['color' => '#36d4ff'],
                    'data' => [
                        'columns' => ['时间', '事件', '状态'],
                        'rows' => [
                            ['09:12', '核心接口巡检完成', '正常'],
                            ['10:26', '新订单同步完成', '正常'],
                            ['11:03', '数据刷新任务执行', '正常'],
                            ['13:18', '大屏访问峰值提醒', '关注'],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function getDemoReport()
    {
        return [
            'report_id'   => 0,
            'report_code' => 'demo',
            'title'       => '演示数据大屏',
            'description' => '内置演示大屏',
            'status'      => 1,
            'config'      => $this->getDefaultConfig(),
        ];
    }

    private function formatReport($report)
    {
        $report['config'] = json_decode($report['config'] ?? '', true);
        if (!is_array($report['config'])) {
            $report['config'] = $this->getDefaultConfig();
        }
        $report['viewer_url'] = (string) url('/screen/viewer/index', ['code' => $report['report_code']]);
        return $report;
    }

    private function makeReportCode()
    {
        return 'screen_' . date('YmdHis') . mt_rand(100, 999);
    }

    private function getSampleItems()
    {
        return [
            'items' => [
                ['name' => '内容管理', 'value' => 86],
                ['name' => '用户增长', 'value' => 72],
                ['name' => '订单转化', 'value' => 63],
                ['name' => '接口调用', 'value' => 95],
                ['name' => '消息触达', 'value' => 58],
            ],
        ];
    }

    private function getTrendItems()
    {
        return [
            ['name' => '09:00', 'value' => 32],
            ['name' => '10:00', 'value' => 48],
            ['name' => '11:00', 'value' => 45],
            ['name' => '12:00', 'value' => 66],
            ['name' => '13:00', 'value' => 75],
            ['name' => '14:00', 'value' => 92],
        ];
    }
}
