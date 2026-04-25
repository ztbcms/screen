<div id="app" class="screen-admin" v-cloak>
    <el-card>
        <div class="screen-toolbar">
            <el-button size="small" type="primary" icon="el-icon-plus" @click="openEdit(0)">新增数据源</el-button>
            <el-input size="small" v-model="listQuery.keyword" placeholder="搜索名称/编码" clearable style="width: 240px;" @keyup.enter.native="getList"></el-input>
            <el-button size="small" icon="el-icon-search" @click="getList">查询</el-button>
        </div>
        <el-table :data="list" style="width: 100%;" v-loading="loading">
            <el-table-column prop="source_id" label="ID" width="80"></el-table-column>
            <el-table-column prop="name" label="名称" min-width="180"></el-table-column>
            <el-table-column prop="source_code" label="编码" min-width="160"></el-table-column>
            <el-table-column prop="source_type" label="类型" width="100"></el-table-column>
            <el-table-column prop="refresh_seconds" label="刷新秒数" width="100"></el-table-column>
            <el-table-column label="状态" width="90">
                <template slot-scope="{row}">
                    <el-tag size="mini" :type="row.status == 1 ? 'success' : 'info'">{{ row.status == 1 ? '启用' : '禁用' }}</el-tag>
                </template>
            </el-table-column>
            <el-table-column label="操作" width="220" align="center">
                <template slot-scope="{row}">
                    <el-button type="text" size="mini" @click="openEdit(row.source_id)">编辑</el-button>
                    <el-button type="text" size="mini" @click="test(row.source_code)">测试</el-button>
                    <el-button type="text" size="mini" style="color:#e74c3c;" @click="handleDelete(row.source_id)">删除</el-button>
                </template>
            </el-table-column>
        </el-table>
        <div class="pagination-container">
            <el-pagination
                layout="total, prev, pager, next, jumper"
                :total="listQuery.total"
                :page-size="listQuery.limit"
                :current-page.sync="listQuery.page"
                @current-change="getList">
            </el-pagination>
        </div>
    </el-card>
</div>

<style>
    .screen-admin {
        padding: 8px;
    }
    .screen-toolbar {
        display: flex;
        gap: 10px;
        align-items: center;
        margin-bottom: 16px;
    }
    .pagination-container {
        padding: 24px 0 8px;
        text-align: right;
    }
</style>

<script>
    $(document).ready(function () {
        new Vue({
            el: '#app',
            data: {
                loading: false,
                list: [],
                listQuery: {page: 1, limit: 20, total: 0, keyword: '', status: ''}
            },
            mounted: function () {
                this.getList();
            },
            methods: {
                getList: function () {
                    var that = this;
                    that.loading = true;
                    that.httpGet("{:api_url('/screen/admin.Datasource/index')}", $.extend({}, that.listQuery, {_action: 'getList'}), function (res) {
                        that.loading = false;
                        if (res.status) {
                            that.list = res.data.items || [];
                            that.listQuery.total = res.data.total_items || 0;
                        } else {
                            that.$message.error(res.msg);
                        }
                    });
                },
                openEdit: function (sourceId) {
                    var that = this;
                    var url = sourceId ? "{:api_url('/screen/admin.Datasource/edit')}?source_id=" + sourceId : "{:api_url('/screen/admin.Datasource/add')}";
                    layer.open({
                        type: 2,
                        title: sourceId ? '编辑数据源' : '新增数据源',
                        content: url,
                        area: ['760px', '86%'],
                        end: function () {
                            that.getList();
                        }
                    });
                },
                test: function (sourceCode) {
                    var that = this;
                    that.httpGet("{:api_url('/screen/admin.Datasource/test')}", {source_code: sourceCode}, function (res) {
                        if (res.status) {
                            layer.open({
                                title: '数据源测试结果',
                                area: ['640px', '520px'],
                                content: '<pre style="white-space:pre-wrap;">' + $('<div/>').text(JSON.stringify(res.data, null, 2)).html() + '</pre>'
                            });
                        } else {
                            that.$message.error(res.msg);
                        }
                    });
                },
                handleDelete: function (sourceId) {
                    var that = this;
                    layer.confirm('确定删除这个数据源吗？', {title: '提示'}, function () {
                        that.httpPost("{:api_url('/screen/admin.Datasource/delete')}", {source_id: sourceId}, function (res) {
                            layer.closeAll();
                            if (res.status) {
                                that.$message.success('删除成功');
                                that.getList();
                            } else {
                                that.$message.error(res.msg);
                            }
                        });
                    });
                }
            }
        });
    });
</script>
