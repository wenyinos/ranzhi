# 然之协同 (Ranzhi)

开源团队协作管理系统 v4.2.2，由[易软天创](http://www.cnezsoft.com/)开发，基于 ZenTaoPHP 框架。

## 功能模块

| 模块 | 说明 |
|------|------|
| **inventory** | 进销存 — 采购单、仓库、库存台账、出入库流水 |
| **crm** | 客户管理 — 客户、联系人、商机、报价、合同、订单、产品 |
| **oa**   | 日常办公 — 考勤、请假、加班、出差、报销、文档、待办 |
| **cash** | 现金记账 — 账户、收支流水、发票 |
| **proj** | 项目管理 — 项目、任务 |
| **team** | 团队分享 — 讨论、消息 |
| **doc**  | 文档管理 |
| **xuanxuan** | 即时通讯（喧喧） |
| **sys**  | 系统管理 — 用户、权限、配置、入口导航 |

## 环境要求

- **PHP**: 8.4+（已完整适配，见「[PHP 8.4+ 兼容性](#php-84-兼容性)」）
- **MySQL**: 8.0+ 推荐（5.7+ 亦可）；安装脚本使用 InnoDB 引擎，转账/批量写入等事务依赖 InnoDB
- **Web Server**: Nginx 或 Apache（需开启 URL Rewrite / 伪静态）
- **Composer**: 2.x（用于安装依赖）

### PHP 扩展依赖

| 扩展 | 用途 | 安装命令（Fedora/RHEL） |
|------|------|------------------------|
| `pdo_mysql` | 数据库连接 | `dnf install php-mysqlnd` |
| `mbstring` | 多字节字符串处理 | 默认已启用 |
| `json` | JSON 编解码 | 默认已启用 |
| `session` | 会话管理 | 默认已启用 |
| `curl` | HTTP 请求 | 默认已启用 |
| `dom` / `xml` / `SimpleXML` | XML/HTML 解析 | 默认已启用 |
| `bcmath` | 高精度计算（cash 模块） | `dnf install php-bcmath` |
| `gd` | 图片处理（验证码、缩略图） | `dnf install php-gd` |
| `zip` | 文件压缩/解压 | 默认已启用 |
| `sockets` | Socket 通信（xuanxuan 即时通讯） | 默认已启用 |

### Composer 依赖安装

```bash
composer install
```

项目依赖以下 Composer 包（声明在 `composer.json`）：
- `phpmailer/phpmailer` ^6.9 — 邮件发送
- `phpoffice/phpspreadsheet` ^2.0 — Excel 导入导出
- `ezyang/htmlpurifier` ^4.17 — HTML 安全过滤
- `guzzlehttp/guzzle` ^7.0 — HTTP 客户端

## 快速开始

### 本地部署

推荐使用 Web 安装向导（v4.2.2 已验证完整安装流程）：

```bash
# 1. 克隆代码
git clone <repo-url> ranzhi
cd ranzhi

# 2. 安装 Composer 依赖
composer install

# 3. 确保 config/、www/data/、tmp/ 可写
chmod -R 777 config www/data tmp

# 4. 浏览器访问安装向导
#    http://your-host/sys/install.php
#    按提示填写数据库信息，向导会自动建库、建表、创建管理员和内置入口
```

手工部署（无安装向导时）：

```bash
# 1-2 同上
# 3. 复制配置并填写数据库连接
cp config/config.php config/my.php

# 4. 导入数据库（需先建库，并建议设置 sql_mode=''）
mysql -u root -p ranzhi < db/ranzhi.sql

# 5. 配置 Web 服务器（见下方伪静态配置）
```

### 伪静态配置（URL Rewrite）

本项目使用 PATH_INFO 模式路由，Web 服务器必须配置伪静态规则。

**Nginx 配置**：

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/ranzhi/www;
    index index.php index.html;

    # 应用路由：/{app}/{module}-{method}.html → /{app}/index.php
    location ~ ^/(sys|crm|oa|cash|proj|team|doc|inventory)(/.+)$ {
        fastcgi_pass unix:/run/php-fpm/www.sock;  # 或 127.0.0.1:9000
        fastcgi_param SCRIPT_FILENAME $document_root/$1/index.php;
        fastcgi_param PATH_INFO $2;
        include fastcgi_params;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php-fpm/www.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

**Apache 配置**（`.htaccess` 或 VirtualHost）：

```apache
<Directory /path/to/ranzhi/www>
    AllowOverride All
    Require all granted
</Directory>
```

Apache 需启用 `mod_rewrite`：`a2enmod rewrite`

**1Panel 面板配置**：

在 1Panel 网站设置 → 伪静态 中选择「自定义」，填入：

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ ^/(sys|crm|oa|cash|proj|team|doc|inventory)(/.+)$ {
    fastcgi_pass 127.0.0.1:9000;
    fastcgi_param SCRIPT_FILENAME $document_root/$1/index.php;
    fastcgi_param PATH_INFO $2;
    include fastcgi_params;
}
```

> 运行目录需设置为 `www`（即站点根目录指向 `ranzhi/www`）。
> 1Panel 默认以 Docker 方式安装 PHP，`fastcgi_pass` 地址为 `127.0.0.1:9000`（容器端口映射）。如使用 Socket 模式，需替换为实际 Socket 路径。

**宝塔面板（BT Panel）配置**：

在宝塔网站设置 → 伪静态 中选择「自定义」，填入：

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ ^/(sys|crm|oa|cash|proj|team|doc|inventory)(/.+)$ {
    fastcgi_pass 127.0.0.1:9000;
    fastcgi_param SCRIPT_FILENAME $document_root/$1/index.php;
    fastcgi_param PATH_INFO $2;
    include fastcgi_params;
}
```

> 运行目录需设置为 `www`。PHP 版本请选择 8.4 及以上。

**Apache 面板（宝塔/aapanel 等）伪静态规则**：

在伪静态设置中选择「自定义」，填入：

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(sys|crm|oa|cash|proj|team|doc|inventory)/(.*)$ $1/index.php/$2 [L,QSA]
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php/$1 [L,QSA]
</IfModule>
```

### Docker 部署

```bash
# 使用 Containerfile 构建镜像
podman build -t ranzhi -f Containerfile .

# 或使用 run.sh（基于 heroku-php-nginx）
composer install
bash run.sh
```

首次访问将进入安装向导，配置数据库和管理员账号。

## 项目结构

```
ranzhi/
├── app/              # 业务模块（MVC）
│   ├── sys/          # 系统核心
│   ├── inventory/    # 进销存
│   │   ├── purchase/ # 采购管理
│   │   ├── warehouse/# 仓库管理
│   │   └── stock/    # 库存管理
│   ├── oa/           # 办公自动化
│   ├── crm/          # 客户管理
│   │   ├── opportunity/ # 商机管线
│   │   ├── quote/    # 报价单
│   │   └── followup/ # 跟进记录
│   ├── cash/         # 财务
│   │   └── invoice/  # 发票管理
│   ├── proj/         # 项目
│   ├── team/         # 团队
│   ├── doc/          # 文档
│   └── xuanxuan/     # 即时通讯
├── config/           # 配置文件
│   ├── config.php    # 主配置（勿直接修改）
│   ├── my.php        # 用户自定义配置
│   ├── rights.php    # 权限配置
│   └── ext/          # 扩展配置
├── db/               # 数据库脚本
│   ├── ranzhi.sql    # 初始化 SQL
│   └── upgrade*.sql  # 升级脚本
├── docs/             # 实施计划文档
├── framework/        # ZenTaoPHP 框架核心
├── lib/              # 第三方库桥接文件
├── www/              # Web 根目录（静态资源、入口文件）
│   ├── sys/index.php # 主入口
│   ├── inventory/    # 进销存入口
│   └── data/         # 上传文件存储
├── composer.json
└── run.sh            # 容器启动脚本
```

## 模块开发

每个模块遵循统一的 MVC 结构：

```
app/{app}/{module}/
├── control.php    # 控制器（继承 control 类）
├── model.php      # 模型（继承 model 类）
├── config.php     # 模块配置
├── view/          # 视图模板（{method}.html.php）
└── lang/          # 多语言（zh-cn.php, en.php）
```

**路由规则**: `{webRoot}/{app}/{module}-{method}.html`

**常用方法**:
- `$this->loadModel('module')` — 加载模型
- `$this->display()` — 渲染视图
- `$this->createLink('module', 'method', 'params')` — 生成链接
- `$this->lang->key` — 多语言文本

## 配置说明

用户配置写在 `config/my.php`，不要直接修改 `config/config.php`。

关键配置项：
- 数据库连接：`$config->db->host`, `$config->db->port`, `$config->db->name`, `$config->db->user`, `$config->db->password`
- URL 模式：`$config->requestType`（`PATH_INFO` 或 `GET`）
- 语言：`$config->default->lang`（`zh-cn`, `zh-tw`, `en`）
- 时区：`$config->timezone`

## 数据库升级

v4.2.2 以 `db/ranzhi.sql` 作为全新安装的唯一事实源，未附独立升级脚本；v4.2.1 → v4.2.2 的数据库差异见下方「v4.2.2 数据库变更」。

```bash
# 历史版本升级脚本按版本顺序执行
mysql -u root -p ranzhi < db/upgrade4.0.sql
mysql -u root -p ranzhi < db/upgrade4.1.sql
mysql -u root -p ranzhi < db/upgrade4.2.1.sql  # v4.2.1: 进销存 + CRM 增强（11 张新表）
```

### v4.2.2 数据库变更

| 变更 | 说明 |
|------|------|
| 全部表 `ENGINE=InnoDB` | 转账、批量记账、余额更新等事务依赖 InnoDB 才会真正回滚 |
| `cash_trade` 索引 | 新增 `type_date(type,date)`、`category`、`currency` |
| `cash_invoice` 索引 | 新增 `deleted`、`status`、`issueDate` |
| `sys_user.password` | `char(32)` → `varchar(255)`，用于 `password_hash` |

存量库（从 v4.2.1 升级）可执行：

```sql
ALTER TABLE cash_trade ENGINE=InnoDB;
ALTER TABLE cash_balance ENGINE=InnoDB;
ALTER TABLE crm_contract ENGINE=InnoDB;
ALTER TABLE crm_contractorder ENGINE=InnoDB;
ALTER TABLE oa_project ENGINE=InnoDB;
ALTER TABLE sys_user MODIFY password VARCHAR(255) NOT NULL DEFAULT '';
ALTER TABLE cash_trade ADD INDEX type_date (type, date), ADD INDEX category (category), ADD INDEX currency (currency);
ALTER TABLE cash_invoice ADD INDEX idx_deleted (deleted), ADD INDEX idx_status (status), ADD INDEX idx_issueDate (issueDate);
```

其余 MyISAM 表可生成转换语句：

```sql
SELECT CONCAT('ALTER TABLE `', table_name, '` ENGINE=InnoDB;')
FROM information_schema.tables
WHERE table_schema = DATABASE() AND engine = 'MyISAM';
```

## v4.2.2 更新内容

v4.2.2 是一次安全加固与运行稳定性版本，主要变更：

**认证与密码**
- 密码存储改为 `password_hash()`，登录兼容旧 md5 格式并在成功后透明重哈希
- 修改密码强制校验原密码
- keepLogin cookie 增加 `HttpOnly` / `SameSite=Lax`（HTTPS 下 `Secure`）
- 登录成功后 `session_regenerate_id()`，移除 GET 传 session_id
- Cookie 自动登录、SSO 登录链路保持兼容

**CSRF 与 SSO**
- 框架层对非 GET 请求校验 `Origin`/`Referer` 同源，跨站 POST 直接拒绝
- SSO 新增 `token + HMAC authcode` 协议，保留旧 `md5(password.key)` 回退
- SSO 响应不再返回密码哈希；entry key 与 SSO token 改用 `random_bytes`

**注入与 XSS**
- 搜索字段名、CRM block、合同、博客、账户对账、block orderBy、用户列表 orderBy 全部参数化/白名单
- `filterXSS()` 增强：移除 `on*` 事件属性、`script/iframe/object/embed/style/form` 等标签、`javascript:`、`data:text/html`
- 线程、公告、文章、文档、任务、交易、联系人、商机、消息等富文本输出点增加过滤

**权限与业务**
- 商机/报价/跟进/地址按客户可见性过滤，详情/编辑/删除均校验
- 请假、报销详情增加创建人/审批人/部门主管校验；审批与打款校验审批人角色和单据状态
- 线索领取改为原子 `UPDATE ... LIMIT`
- 合同取消不再重置仍挂在其他有效合同上的订单
- cron 禁用 system 类型命令；vcard 限制本人/管理员；上传危险扩展名扩充并精确匹配；`www/data/` 增加禁止 PHP 执行的 `.htaccess`

**数据正确性与性能**
- 修复导入预览 `$i + 1;` 导致主记录丢失、CTM 导出 `nextDate` 错拷、发票税额完全由用户提交
- 批量记账/更新/导入/明细/余额更新包事务；对账累加改整数分
- 导入查重、invest/loan 汇总、合同统计/导出、group 成员查询改为批量查询
- 实现 `printRegion()`，恢复文章/消息页面侧栏
- 修复安装向导：表名前缀正则不再误伤索引名；建表前 `USE` 数据库以执行 INSERT/ALTER

**验证记录（2026-12-07）**
- 环境：PHP 8.5 + MySQL 8.0，全新容器安装
- 全量 `php -l`：945 个文件零错误（排除 `app/*/ext/*` 合并文件）
- Web 安装向导：step0→step4 完整跑通，70 张表全部 InnoDB
- 登录后遍历 155 条无参路由 × 中英双语：零 Fatal/Parse/Uncaught
- 运行态业务链路：CRM（客户/联系人/订单/商机/报价/跟进）、cash（记账/转账/发票/批量记账）、OA（请假审批、报销审批与打款）、项目、文档、上传、搜索、改密、cookie 自动登录全部通过
- 普通用户越权验证：客户/商机详情跳访问受限，删除他人发票被拒，请假/报销详情受限

## 已知问题与修复

### PHP 8.4+ 兼容性

> 验证时间：2026-10-20　验证环境：PHP 8.4.26 / 8.5.11 + MySQL 5.7 + `db/ranzhi.sql` 全新安装
> 验证方式：全量 `php -l` 语法检查、PHP 8.0–8.5 移除/废弃 API 静态扫描、容器内实际运行（登录后遍历全部 685 个路由，中英文各一轮）

**结论：已完成 PHP 8.4+ 移植。** 全量 `php -l` 在 8.4 与 8.5 下无语法错误与编译期废弃警告；685 个路由在中文与英文环境下均为零 Fatal error、零 Warning、零 Deprecated。

#### 框架级修复

**1. `call_user_func_array()` 命名参数（PHP 8.0+）**

- 文件：`framework/control.class.php`
- 问题：PHP 8.0 起数组的字符串键会被当作命名参数，`$this->fetch('file', 'download', "fileID=1&module=")` 这类调用会抛 `Unknown named parameter`
- 修复：调用前对参数做 `array_values()`

**2. `$GLOBALS` 不可 unset（PHP 8.1+）**

- 文件：`framework/base/router.class.php`
- 修复：移除 `unset($GLOBALS)` 和 `unset($_REQUEST)`

**3. `$lang` 子属性未初始化（PHP 8.2+）**

- 文件：`framework/base/router.class.php`
- 原因：语言文件引用了未初始化的模块属性（如 `$lang->block->orderByList->trade`），PHP 8.2+ 不再静默创建
- 修复：添加 `langBag` 类（实现 `ArrayAccess`，通过 `__get` 自动创建子层），并提供 `toArray()` 供需要真数组的场景（`ksort`、数组相加等）转换

**4. `E_STRICT` 常量（PHP 8.4 废弃）**

- 文件：`framework/base/router.class.php`
- 修复：`error_reporting(E_ALL & ~ E_STRICT)` → `error_reporting(E_ALL)`，错误分级判断改用 `E_DEPRECATED`

**5. `${var}` 字符串插值（PHP 8.2 废弃）**

- 文件：`framework/base/helper.class.php`
- 修复：`"\$${objName}->..."` → `"\$$objName->..."`

**6. `get_magic_quotes_gpc()` 等已移除函数**

- 文件：`framework/base/helper.class.php`, `app/sys/common/model.php`, `lib/base/dao/dao.class.php`
- 修复：移除所有 `get_magic_quotes_gpc` / `get_magic_quotes_runtime` 调用

**7. `FILTER_SANITIZE_MAGIC_QUOTES`（PHP 8.0 移除）**

- 文件：`lib/base/filter/filter.class.php`
- 修复：改用 `FILTER_SANITIZE_ADD_SLASHES`

**8. 动态属性（PHP 8.2 deprecated）**

- 框架核心类添加 `#[\AllowDynamicProperties]`：`baseModel`, `baseControl`, `baseRouter`, `baseDAO`, `baseSQL`, `basePager`, `baseValidater`, `baseFixer`, `baseHTML`, `baseJS`, `baseCSS`, `config`, `language`, `super`

#### 业务代码修复

**1. 参数顺序与函数签名**

- `implode($array, ',')` / `join($array, ',')` 旧参数顺序（PHP 8.0 移除）→ 统一改为 `implode(',', $array)`：`app/oa/refund/control.php`、`app/sys/group/control.php`、`app/sys/package/view/*.html.php`、`app/team/forum/model.php`、`app/team/forum/view/board.html.php`
- 可选参数写在必需参数之前（PHP 8.0 废弃）→ 给必需参数补默认值：`app/sys/article/model.php`、`app/sys/common/model.php`、`app/sys/message/model.php`、`app/sys/tree/model.php`、`app/oa/trip/model.php`
- `date(DT_DATE1, $date)` 传入字符串 → 加 `(int)` 转换：`app/cash/depositor/control.php`

**2. null / false 上的属性赋值与数组成员访问（PHP 8 中为 Error）**

- DAO 层：`query()` 出错时返回 `null`（原先返回不可用的 `PDOStatement`）；`fetch()` / `fetchAll()` / `fetchGroup()` / `fetchPairs()` 增加 null 保护：`lib/base/dao/dao.class.php`
- 记录不存在时提前返回：`app/oa/refund/model.php`、`app/crm/contact/model.php`、`app/sys/file/model.php`、`app/oa/lieu/control.php`、`app/cash/trade/control.php`、`app/oa/announce/control.php`、`app/sys/todo/control.php`、`app/sys/entry/control.php`
- `$action` 为空时提前返回：`app/oa/{refund,overtime,makeup,lieu,leave,attend}/control.php`、`app/crm/{order,leads}/control.php`、`app/sys/{todo,customer}/control.php`
- `count()` / `array_slice()` / `array_keys()` / `in_array()` / `implode()` 收到 null → 加 `(array)` 转换：`app/doc/doc/control.php`、`app/sys/article/`、`app/oa/announce/`、`app/proj/block/control.php`
- `fopen('')` 抛 `ValueError` → 加空值检查：`lib/pclzip/pclzip.class.php`、`app/sys/schema/model.php`

**3. 语言文件中间层未初始化**

- `cash` / `proj` / `team` 的 `block` 模块语言文件（中英繁共 9 个）补 `orderByList` / `typeList` / `groupByList` / `statusList` 初始化
- `app/sys/group/model.php` 中 `ksort($lang->...->methodOrder)` 前先转数组

**4. 上游遗留的坏代码**

| 位置 | 问题 | 处理 |
|------|------|------|
| `app/sys/article/`、`app/sys/message/` 视图 | 调用不存在的 `blockModel::printRegion()` | 移除死调用 |
| `app/sys/article/control.php` | 调用不存在的 `companyModel::getContact()` | 移除死调用（视图从未使用该变量） |
| `app/sys/entry/control.php` | 调用不存在的 `entryModel::checkIP()` | 在 `entry/model.php` 中实现（按 `ip` 字段白名单校验） |
| `app/sys/entry/model.php` | `getAllDepts()` 引用了不存在的表常量 `TABLE_DEPT` | 返回空数组（本项目无部门表） |
| `app/sys/webapp/control.php` | 调用不存在的 `webappModel::getLocalAppByID()` | 改用 `getLocalApps('id')` |
| `app/oa/leave/control.php` | `if(!reviewedBy)` 缺少 `$` 前缀 | 补上 `$` |
| `app/cash/contact/control.php` | `getList()` 调用参数错位（pager 传给了 origin） | 补齐缺失的 `status` 参数 |
| `app/doc/doc/control.php` | `json_decode()` 结果按数组使用 | 加 `true` 参数返回数组 |
| `app/sys/task/*` 视图、`app/sys/search/model.php` | 在 sys 应用下加载 `project` 模型 | 改为 `loadModel('project', 'proj')` |
| `app/sys/user/control.php` | 在 sys 应用下加载 `thread` / `reply` 模型 | 改为 `loadModel(..., 'team')` |

**5. PHP 8.5 新增废弃（一并处理）**

- 反引号运算符 → `shell_exec()`：`app/sys/mail/model.php`、`bin/daemon.php`
- 隐式可空参数 `Type $x = null` → `?Type $x = null`：`lib/crontab/crontab.class.php`

#### 第三方库

| 旧库 | 新库 | 方式 |
|------|------|------|
| PHPExcel 1.8 | PhpSpreadsheet 2.x | Composer + `class_alias` 桥接（`lib/phpexcel/phpexcel.class.php`） |
| PHPMailer 5.1 | PHPMailer 6.x | Composer + `class_alias` 桥接（`lib/phpmailer/phpmailer.class.php`） |
| HTMLPurifier 4.6 | HTMLPurifier 4.17 | Composer 直接替换 |
| Snoopy 1.2.4 | Guzzle 7.x | 重写为 Guzzle 包装器（`lib/snoopy/snoopy.class.php`） |

已删除的死代码：`lib/phpexcel/PHPExcel/`（旧 PHPExcel 1.8 全量源码，312 个文件）、`lib/phpexcel/xlsx/`、`lib/phpmailer/class.pop3.php`、`lib/phpmailer/class.smtp.php`。

#### 已知限制

- `app/*/ext/model/*.php` 是**合并进 `model.php` 类体**的扩展文件，单独 `php -l` 会报语法错误（如 `app/sys/user/ext/model/xuanxuan.php`），这是框架设计，运行时正常。
- 未覆盖的验证范围：邮件发送、Excel 导入导出、备份/打包等依赖外部服务或涉及写操作的功能，以及前端 JS 交互路径。

### PHP 7.4 兼容性修复（历史）

**1. `cash/dashboard` 页面报错 — `array_diff()` stdClass 类型错误**

- 文件：`app/cash/block/control.php:139`
- 修复：`array_diff()` → `array_diff_key()`

**2. `cash/trade/report` 页面报错 — 空数据时日期值无效**

- 文件：`app/cash/trade/control.php:981`
- 修复：`current($tradeYears)` → `current($tradeYears) ?: date('Y')`

## 许可证

Z Public License 1.2（ZPL） — 详见 [doc/LICENSE](doc/LICENSE)
