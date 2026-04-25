<div id="app" class="source-edit" v-cloak>
    <el-form label-position="top" size="small">
        <el-form-item label="数据源名称">
            <el-input v-model="form.name" placeholder="例如：订单实时统计"></el-input>
        </el-form-item>
        <el-form-item label="数据源编码">
            <el-input v-model="form.source_code" placeholder="可留空自动生成，组件绑定使用"></el-input>
        </el-form-item>
        <el-form-item label="数据类型">
            <el-radio-group v-model="form.source_type">
                <el-radio-button label="mock">模拟数据</el-radio-button>
                <el-radio-button label="json">静态JSON</el-radio-button>
                <el-radio-button label="api">接口数据</el-radio-button>
            </el-radio-group>
        </el-form-item>
        <template v-if="form.source_type === 'api'">
            <el-form-item label="接口地址">
                <el-input v-model="form.api_url" placeholder="https://example.com/api/stats"></el-input>
            </el-form-item>
            <el-form-item label="请求方式">
                <el-radio-group v-model="form.request_method">
                    <el-radio-button label="GET">GET</el-radio-button>
                    <el-radio-button label="POST">POST</el-radio-button>
                </el-radio-group>
            </el-form-item>
            <el-form-item label="请求参数JSON">
                <el-input type="textarea" :rows="4" v-model="form.request_params" placeholder='{"tenant_id":1}'></el-input>
            </el-form-item>
            <el-form-item label="响应路径">
                <el-input v-model="form.response_path" placeholder="例如 data.items；留空表示使用完整响应"></el-input>
            </el-form-item>
        </template>
        <template v-if="form.source_type === 'json'">
            <el-form-item label="静态数据JSON">
                <el-input type="textarea" :rows="10" v-model="form.static_data"></el-input>
            </el-form-item>
            <el-form-item label="响应路径">
                <el-input v-model="form.response_path" placeholder="例如 data；留空表示使用完整JSON"></el-input>
            </el-form-item>
        </template>
        <el-form-item label="刷新秒数">
            <el-input-number v-model="form.refresh_seconds" :min="5" controls-position="right"></el-input-number>
        </el-form-item>
        <el-form-item label="状态">
            <el-switch v-model="form.status" :active-value="1" :inactive-value="0" active-text="启用" inactive-text="禁用"></el-switch>
        </el-form-item>
        <div class="form-actions">
            <el-button type="primary" icon="el-icon-check" @click="save">保存</el-button>
            <el-button icon="el-icon-view" @click="test">测试</el-button>
        </div>
    </el-form>
</div>

<style>
    .source-edit {
        padding: 16px;
    }
    .source-edit .el-input-number {
        width: 180px;
    }
    .form-actions {
        margin-top: 18px;
    }
</style>

<script>
    $(document).ready(function () {
        var SOURCE_ID = <?php echo intval($source_id ?? 0); ?>;
        new Vue({
            el: '#app',
            data: {
                form: {
                    source_id: SOURCE_ID,
                    name: '',
                    source_code: '',
                    source_type: 'mock',
                    api_url: '',
                    request_method: 'GET',
                    request_params: '{}',
                    response_path: '',
                    static_data: JSON.stringify({items: [{name: 'A', value: 40}, {name: 'B', value: 68}]}, null, 2),
                    refresh_seconds: 30,
                    status: 1
                }
            },
            mounted: function () {
                if (SOURCE_ID > 0) {
                    this.loadDetail();
                }
            },
            methods: {
                loadDetail: function () {
                    var that = this;
                    that.httpGet("{:api_url('/screen/admin.Datasource/edit')}", {source_id: SOURCE_ID, _action: 'getDetail'}, function (res) {
                        if (res.status) {
                            that.form = $.extend(that.form, res.data);
                        } else {
                            that.$message.error(res.msg);
                        }
                    });
                },
                save: function () {
                    var that = this;
                    that.httpPost("{:api_url('/screen/admin.Datasource/save')}", that.form, function (res) {
                        if (res.status) {
                            that.form = $.extend(that.form, res.data);
                            that.$message.success('保存成功');
                        } else {
                            that.$message.error(res.msg);
                        }
                    });
                },
                test: function () {
                    var that = this;
                    if (!that.form.source_code) {
                        that.$message.warning('请先保存后再测试');
                        return;
                    }
                    that.httpGet("{:api_url('/screen/admin.Datasource/test')}", {source_code: that.form.source_code}, function (res) {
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
                }
            }
        });
    });
</script>
