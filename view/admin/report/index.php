<div id="app" class="screen-admin" v-cloak>
    <el-card>
        <div class="screen-toolbar">
            <el-button size="small" type="primary" icon="el-icon-plus" @click="openEditor(0)">新增大屏</el-button>
            <el-input size="small" v-model="listQuery.keyword" placeholder="搜索名称/编码" clearable style="width: 240px;" @keyup.enter.native="getList"></el-input>
            <el-select size="small" v-model="listQuery.status" placeholder="状态" clearable style="width: 120px;">
                <el-option label="已发布" value="1"></el-option>
                <el-option label="草稿" value="0"></el-option>
            </el-select>
            <el-button size="small" icon="el-icon-search" @click="getList">查询</el-button>
        </div>

        <el-table :data="list" style="width: 100%;" v-loading="loading">
            <el-table-column prop="report_id" label="ID" width="80"></el-table-column>
            <el-table-column prop="title" label="大屏名称" min-width="180"></el-table-column>
            <el-table-column prop="report_code" label="编码" min-width="160"></el-table-column>
            <el-table-column label="状态" width="100">
                <template slot-scope="{row}">
                    <el-tag size="mini" :type="row.status == 1 ? 'success' : 'info'">{{ row.status == 1 ? '已发布' : '草稿' }}</el-tag>
                </template>
            </el-table-column>
            <el-table-column label="更新时间" width="170">
                <template slot-scope="{row}">
                    {{ row.update_time | getFormatDatetime }}
                </template>
            </el-table-column>
            <el-table-column label="操作" width="280" align="center">
                <template slot-scope="{row}">
                    <el-button type="text" size="mini" @click="openEditor(row.report_id)">编辑</el-button>
                    <el-button type="text" size="mini" @click="openViewer(row.report_code)">预览</el-button>
                    <el-button type="text" size="mini" @click="copyUrl(row.viewer_url)">复制链接</el-button>
                    <el-button type="text" size="mini" style="color:#e74c3c;" @click="handleDelete(row.report_id)">删除</el-button>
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
                listQuery: {
                    page: 1,
                    limit: 20,
                    total: 0,
                    keyword: '',
                    status: ''
                }
            },
            mounted: function () {
                this.getList();
            },
            methods: {
                getList: function () {
                    var that = this;
                    that.loading = true;
                    var data = $.extend({}, that.listQuery, {_action: 'getList'});
                    that.httpGet("{:api_url('/screen/admin.Report/index')}", data, function (res) {
                        that.loading = false;
                        if (res.status) {
                            that.list = res.data.items || [];
                            that.listQuery.total = res.data.total_items || 0;
                        } else {
                            that.$message.error(res.msg);
                        }
                    });
                },
                openEditor: function (reportId) {
                    var that = this;
                    var url = reportId ? "{:api_url('/screen/admin.Report/edit')}?report_id=" + reportId : "{:api_url('/screen/admin.Report/add')}";
                    layer.open({
                        type: 2,
                        title: reportId ? '编辑数据大屏' : '新增数据大屏',
                        content: url,
                        area: ['96%', '96%'],
                        end: function () {
                            that.getList();
                        }
                    });
                },
                openViewer: function (code) {
                    window.open("{:api_url('/screen/viewer/index')}?code=" + encodeURIComponent(code));
                },
                copyUrl: function (url) {
                    var input = document.createElement('input');
                    input.value = location.origin + url;
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    document.body.removeChild(input);
                    this.$message.success('链接已复制');
                },
                handleDelete: function (reportId) {
                    var that = this;
                    layer.confirm('确定删除这个大屏吗？', {title: '提示'}, function () {
                        that.httpPost("{:api_url('/screen/admin.Report/delete')}", {report_id: reportId}, function (res) {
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
