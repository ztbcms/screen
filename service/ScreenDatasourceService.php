<?php

namespace app\screen\service;

use app\common\service\BaseService;
use app\screen\model\ScreenDatasourceModel;

/**
 * 数据大屏数据源服务
 */
class ScreenDatasourceService extends BaseService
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
        $query = ScreenDatasourceModel::where([]);
        if (!empty($params['keyword'])) {
            $query->whereLike('name|source_code', '%' . $params['keyword'] . '%');
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', intval($params['status']));
        }

        $total = $query->count();
        $items = $query->order('source_id desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        return self::createReturnList(true, $items, $page, $limit, $total, ceil($total / $limit));
    }

    public function getEnabledList()
    {
        try {
            $items = ScreenDatasourceModel::where('status', 1)
                ->field('source_id,source_code,name,source_type,refresh_seconds')
                ->order('source_id desc')
                ->select()
                ->toArray();
        } catch (\Exception $e) {
            $items = [];
        }

        return self::createReturn(true, $items);
    }

    public function getDetail($sourceId)
    {
        $source = ScreenDatasourceModel::where('source_id', intval($sourceId))->findOrEmpty();
        if ($source->isEmpty()) {
            return self::createReturn(false, null, '数据源不存在');
        }
        return self::createReturn(true, $source->toArray());
    }

    public function save($data)
    {
        $sourceId = intval($data['source_id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $sourceCode = trim($data['source_code'] ?? '');
        $sourceType = trim($data['source_type'] ?? 'mock');
        $apiUrl = trim($data['api_url'] ?? '');
        $requestMethod = strtoupper(trim($data['request_method'] ?? 'GET'));
        $requestParams = trim($data['request_params'] ?? '');
        $responsePath = trim($data['response_path'] ?? '');
        $staticData = trim($data['static_data'] ?? '');
        $refreshSeconds = max(5, intval($data['refresh_seconds'] ?? 30));
        $status = intval($data['status'] ?? 1);

        if ($name === '') {
            return self::createReturn(false, null, '请输入数据源名称');
        }
        if ($sourceCode === '') {
            $sourceCode = 'source_' . date('YmdHis') . mt_rand(100, 999);
        }
        if (!preg_match('/^[a-zA-Z0-9_-]{2,64}$/', $sourceCode)) {
            return self::createReturn(false, null, '数据源编码只允许字母、数字、中划线和下划线');
        }
        if (!in_array($sourceType, ['mock', 'json', 'api'])) {
            return self::createReturn(false, null, '数据源类型不正确');
        }
        if ($sourceType === 'api' && $apiUrl === '') {
            return self::createReturn(false, null, '接口数据源需要填写接口地址');
        }
        if ($requestParams !== '' && json_decode($requestParams, true) === null) {
            return self::createReturn(false, null, '请求参数必须是JSON');
        }
        if ($staticData !== '' && json_decode($staticData, true) === null) {
            return self::createReturn(false, null, '静态数据必须是JSON');
        }

        $existsQuery = ScreenDatasourceModel::where('source_code', $sourceCode);
        if ($sourceId > 0) {
            $existsQuery->where('source_id', '<>', $sourceId);
        }
        if ($existsQuery->count() > 0) {
            return self::createReturn(false, null, '数据源编码已存在');
        }

        $saveData = [
            'name'            => $name,
            'source_code'     => $sourceCode,
            'source_type'     => $sourceType,
            'api_url'         => $apiUrl,
            'request_method'  => in_array($requestMethod, ['GET', 'POST']) ? $requestMethod : 'GET',
            'request_params'  => $requestParams,
            'response_path'   => $responsePath,
            'static_data'     => $staticData,
            'refresh_seconds' => $refreshSeconds,
            'status'          => $status ? 1 : 0,
        ];

        if ($sourceId > 0) {
            $source = ScreenDatasourceModel::where('source_id', $sourceId)->findOrEmpty();
            if ($source->isEmpty()) {
                return self::createReturn(false, null, '数据源不存在');
            }
            $source->save($saveData);
        } else {
            $source = ScreenDatasourceModel::create($saveData);
            $sourceId = $source->source_id;
        }

        return $this->getDetail($sourceId);
    }

    public function delete($sourceId)
    {
        $source = ScreenDatasourceModel::where('source_id', intval($sourceId))->findOrEmpty();
        if ($source->isEmpty()) {
            return self::createReturn(false, null, '数据源不存在');
        }
        $source->delete();
        return self::createReturn(true, null, '删除成功');
    }

    public function fetchData($sourceCode)
    {
        if ($sourceCode === '' || $sourceCode === 'mock') {
            return self::createReturn(true, $this->mockData());
        }

        try {
            $source = ScreenDatasourceModel::where('source_code', $sourceCode)
                ->where('status', 1)
                ->findOrEmpty();
        } catch (\Exception $e) {
            return self::createReturn(false, null, '数据源不存在或已禁用');
        }
        if ($source->isEmpty()) {
            return self::createReturn(false, null, '数据源不存在或已禁用');
        }
        $source = $source->toArray();

        if ($source['source_type'] === 'mock') {
            return self::createReturn(true, $this->mockData($sourceCode));
        }
        if ($source['source_type'] === 'json') {
            $data = json_decode($source['static_data'] ?: '{}', true);
            return self::createReturn(true, $this->pickResponsePath($data, $source['response_path']));
        }

        $params = json_decode($source['request_params'] ?: '{}', true) ?: [];
        $res = $this->requestApi($source['api_url'], $source['request_method'], $params);
        if (!$res['status']) {
            return $res;
        }
        return self::createReturn(true, $this->pickResponsePath($res['data'], $source['response_path']));
    }

    public function mockData($seed = '')
    {
        $base = abs(crc32($seed . date('YmdHi'))) % 20;
        return [
            'value' => 6800 + $base * 73,
            'unit'  => '次',
            'trend' => '+' . (8 + $base / 10) . '%',
            'items' => [
                ['name' => '华东', 'value' => 72 + $base],
                ['name' => '华南', 'value' => 61 + intval($base / 2)],
                ['name' => '华北', 'value' => 55 + intval($base / 3)],
                ['name' => '西南', 'value' => 49 + intval($base / 4)],
                ['name' => '西北', 'value' => 38 + intval($base / 5)],
            ],
            'columns' => ['时间', '事件', '状态'],
            'rows' => [
                [date('H:i'), '实时数据刷新完成', '正常'],
                [date('H:i', time() - 300), '数据源连接检测', '正常'],
                [date('H:i', time() - 600), '报表访问统计更新', '正常'],
            ],
        ];
    }

    private function requestApi($url, $method, $params)
    {
        $method = strtoupper($method);
        if ($method === 'GET' && !empty($params)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        }
        $body = curl_exec($ch);
        $error = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code >= 400) {
            return self::createReturn(false, null, $error ?: '接口请求失败');
        }
        $data = json_decode($body, true);
        if ($data === null) {
            return self::createReturn(false, null, '接口返回不是JSON');
        }
        return self::createReturn(true, $data);
    }

    private function pickResponsePath($data, $path)
    {
        if ($path === '') {
            return $data;
        }
        $segments = explode('.', $path);
        foreach ($segments as $segment) {
            if (is_array($data) && array_key_exists($segment, $data)) {
                $data = $data[$segment];
            } else {
                return [];
            }
        }
        return $data;
    }
}
