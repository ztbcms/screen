<?php

return [
    [
        'parentid' => 0,
        'route'    => 'screen/admin.Report/index',
        'type'     => 0,
        'status'   => 1,
        'name'     => '数据大屏',
        'remark'   => '',
        'child'    => [
            [
                'route'  => 'screen/admin.Report/index',
                'type'   => 1,
                'status' => 1,
                'name'   => '大屏管理',
                'remark' => '',
                'child'  => [
                    [
                        'route'  => 'screen/admin.Report/add',
                        'type'   => 1,
                        'status' => 0,
                        'name'   => '新增大屏',
                        'remark' => '',
                        'child'  => [],
                    ],
                    [
                        'route'  => 'screen/admin.Report/edit',
                        'type'   => 1,
                        'status' => 0,
                        'name'   => '编辑大屏',
                        'remark' => '',
                        'child'  => [],
                    ],
                    [
                        'route'  => 'screen/admin.Report/delete',
                        'type'   => 1,
                        'status' => 0,
                        'name'   => '删除大屏',
                        'remark' => '',
                        'child'  => [],
                    ],
                ],
            ],
            [
                'route'  => 'screen/admin.Datasource/index',
                'type'   => 1,
                'status' => 1,
                'name'   => '数据源管理',
                'remark' => '',
                'child'  => [
                    [
                        'route'  => 'screen/admin.Datasource/add',
                        'type'   => 1,
                        'status' => 0,
                        'name'   => '新增数据源',
                        'remark' => '',
                        'child'  => [],
                    ],
                    [
                        'route'  => 'screen/admin.Datasource/edit',
                        'type'   => 1,
                        'status' => 0,
                        'name'   => '编辑数据源',
                        'remark' => '',
                        'child'  => [],
                    ],
                    [
                        'route'  => 'screen/admin.Datasource/delete',
                        'type'   => 1,
                        'status' => 0,
                        'name'   => '删除数据源',
                        'remark' => '',
                        'child'  => [],
                    ],
                ],
            ],
        ],
    ],
];
