# 功率模块健康度评估与预测系统软件 | Power Module Health Assessment & Prediction

面向电力电子功率模块的健康管理软件，集多源数据采集、多维度健康度评估、剩余寿命预测、实时可视化监控与智能优化建议于一体，帮助用户实时掌握功率模块健康状态、提前规划预测性维护 🩺⚡


## 🌟 项目核心亮点
- 🔹 **多源数据采集**：支持数据库、REST API、本地文件（CSV / JSON）与 IoT 设备数据接入，插件式适配器架构
- 🔹 **多维度健康度评估**：从性能、效率、稳定性、温度、电压五个维度加权评分，输出 0-100 综合健康指数
- 🔹 **剩余寿命预测**：结合历史退化趋势与实时数据，支持时间序列分析（ARIMA / LSTM）与机器学习模型（随机森林 / SVM）
- 🔹 **实时可视化监控**：ECharts 仪表盘、雷达图、趋势图 + Socket.IO 实时数据推送，多终端自适应
- 🔹 **智能优化建议**：基于评估与预测结果自动匹配维护建议，支持报告生成与导出
- 🔹 **模块化易扩展**：采集、评估、预测、可视化、报告各模块解耦，便于替换算法与新增数据源


## 核心技术栈
- **前端**：HTML5 + CSS3 + ECharts 5.4.3 + Socket.IO Client 4.7.2
- **后端服务**：PHP（REST JSON API）、Node.js + Socket.IO（实时数据服务）、Python（寿命预测模型）
- **数据层**：MySQL / PostgreSQL / Redis（时序与关系数据分层存储，支持 CSV / JSON 文件接入）


## 功能特性
### 核心功能 🚀
- 📥 **数据采集与预处理**：高级数据采集（`advanced_data_collection.php`）、数据处理流水线（`data_processing_pipeline.php`），含异常值处理与缺失值填充
- 🧮 **健康度评估**：健康评估引擎（`health_assessor.php`）、综合健康分析（`composite_analyzer.php`），支持动态阈值与加权评分
- 📉 **失效预测**：基于退化趋势的故障预测（`failure_prediction.php`）与寿命预测脚本
- 📊 **可视化看板**：
  - 系统健康度评估页（`health_dashboard.html`）：综合评分、五维雷达图、健康度历史趋势
  - 剩余寿命预测页（`prediction_dashboard.html`）：RUL 预测值、置信区间、退化曲线
  - 实时监测页（`realtime_monitor.html`）：实时曲线、阈值告警、WebSocket 推送
- 💡 **优化建议**：`optimization_advisor.php` 根据健康评分与预测结果生成针对性维护 / 运行建议
- 📄 **动态报告**：`dynamic_report_generator.php` 生成健康评估报告
- 🗣️ **反馈收集**：`feedback_collector.php` 收集运维反馈以持续优化模型
- ⚙️ **配置管理**：`settings.php` 管理评估阈值与系统参数


## 🚀 快速开始
### 1. 克隆仓库
```bash
git clone https://github.com/daodiaoren-tlh/Power-Module-Health-Assessment.git
cd Power-Module-Health-Assessment
```

### 2. 启动 API 与页面
```bash
# 安装实时服务依赖并启动（默认 3000 端口，向前端推送实时监测数据）
npm install socket.io
node server/realtime_server.js

# 启动 PHP 内置服务器提供 REST API 与静态页面（8080 端口）
php -S localhost:8080
```
浏览器访问：
- `http://localhost:8080/templates/health_dashboard.html` —— 系统健康度评估
- `http://localhost:8080/templates/prediction_dashboard.html` —— 剩余寿命预测
- `http://localhost:8080/templates/realtime_monitor.html` —— 实时监测

### 3. API 接口
| 接口 | 方法 | 说明 |
|------|------|------|
| `/api/health.php` | GET | 返回综合健康评分、五维维度得分与历史趋势 |
| `/api/predictions.php` | GET | 返回剩余寿命预测结果与置信区间 |
| `/api/settings.php` | GET / POST | 读取与更新评估阈值、系统配置 |


## 文件结构
```
Power-Module-Health-Assessment/
├─ api/                              # REST API 接口（PHP）
│  ├─ health.php                     # 健康度数据接口
│  ├─ predictions.php                # 寿命预测数据接口
│  └─ settings.php                   # 配置管理接口
├─ path/to/                          # 核心业务模块（PHP）
│  ├─ advanced_data_collection.php   # 高级数据采集
│  ├─ data_processing_pipeline.php   # 数据处理流水线
│  ├─ health_assessor.php            # 健康度评估
│  ├─ composite_analyzer.php         # 多维综合分析
│  ├─ failure_prediction.php         # 故障 / 失效预测
│  ├─ realtime_monitor.php           # 实时监测逻辑
│  ├─ optimization_advisor.php       # 优化建议生成
│  ├─ dynamic_report_generator.php   # 动态报告生成
│  └─ feedback_collector.php         # 用户反馈收集
├─ server/
│  └─ realtime_server.js             # Node.js + Socket.IO 实时数据服务
├─ templates/                        # 前端可视化页面（ECharts）
│  ├─ health_dashboard.html          # 健康度评估看板
│  ├─ prediction_dashboard.html      # 剩余寿命预测看板
│  └─ realtime_monitor.html          # 实时监测看板
└─ power_module_life_prediction.py   # Python 寿命预测模型脚本
```


## 常见问题（FAQ）
1. **Q：页面打开后图表没有数据？**
   A：请先启动 PHP 服务器（`php -S localhost:8080`），确保通过 `http://localhost:8080/templates/...` 访问，`/api/*.php` 接口才能正常响应。

2. **Q：实时监测页连接不上 WebSocket？**
   A：请先执行 `node server/realtime_server.js` 启动 3000 端口的实时推送服务。

3. **Q：预测页面显示的是模拟数据还是真实模型结果？**
   A：接口内置模拟数据便于演示；接入真实数据时，可将 `api/predictions.php` 替换为调用 Python 预测模型或数据库结果。

4. **Q：如何新增数据源？**
   A：参照 `advanced_data_collection.php` 中的适配器接口，新增对应数据源适配器并在采集配置中注册即可。


## 许可证
本项目采用 **MIT 许可证** 开源，允许商用、修改、分发及二次开发。
