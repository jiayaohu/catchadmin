---
name: catchadmin-framework
description: >-
  CatchAdmin 全栈开发专家规则。在开发 CatchAdmin、Catch 模块、PHP Laravel 后台、
  或使用 CatchModel/CatchController 时使用。覆盖项目结构、模型、控制器、路由、
  软删除、枚举、数据库迁移等规范与常见坑点。
---
# CatchAdmin 全栈开发专家规则

## 一、项目结构与模块化 (核心)

### 1.1 目录结构规范
- **API/后台业务代码**：全部位于 `app/` 目录下，遵循MVC（Controller, Service, Model）。
- **可插拔业务模块**：位于 `modules/` 目录，每个模块需包含完整结构：
  ```
  modules/ModuleName/
  ├── Http/
  │   ├── Controllers/     # 控制器
  │   └── Requests/        # 请求验证类
  ├── Models/              # 模型
  ├── Database/
  │   └── migrations/      # 数据库迁移
  ├── Providers/           # 服务提供者
  ├── routes/
  │   └── route.php       # 路由定义
  └── Installer.php       # 模块安装器（必需）
  ```
- **前端视图**：对应模块的Vue页面放在 `web/src/views/modules/模块名/` 下。

### 1.2 模块激活与安装
- 新模块开发后，**必须**在后台"系统管理 -> 模块管理"中安装启用。
- 系统会更新 `storage/app/modules.json`，路由未生效时，首要检查此文件。
- 模块必须实现 `Installer` 类，提供模块信息（title, name, path, provider等）。
- 模块必须注册 `ServiceProvider`，在 `Installer::info()` 中指定。

### 1.3 通用代码组织
- 工具类、跨模块共享服务，应置于 `app/Common/` 或内置的 `Common` 模块中。
- 枚举类统一放在 `Modules\Common\Enums` 命名空间下。

## 二、数据层与查询规范 (极易出错)

### 2.1 模型基类与属性
- **必须继承** `Catch\Base\CatchModel`，不要直接继承 `Illuminate\Database\Eloquent\Model`。
- 模型核心属性配置：
  ```php
  protected array $fields = [];      // 列表显示字段
  protected array $form = [];        // 表单填充字段
  public array $searchable = [];     // 搜索字段配置，格式：['field' => 'like|eq|in']
  protected $appends = [];           // 追加字段（访问器）
  ```

### 2.2 软删除处理（⚠️ 极易出错）
- 任何包含 `deleted_at` 字段的模型，在查询时**必须**显式处理：
  - `->where('deleted_at', 0)` 或 `->whereNull('deleted_at')`
- 框架默认：`deleted_at = 0` 表示未删除，`NULL` 或时间戳表示已删除。
- **漏写条件将导致数据"消失"**，这是最常见的bug来源。
- 推荐在模型的全局Scope中设置此条件，一劳永逸：
  ```php
  protected static function booted()
  {
      static::addGlobalScope('notDeleted', function ($query) {
          $query->where('deleted_at', 0);
      });
  }
  ```

### 2.3 模型便捷方法
- `CatchModel` 提供了丰富的便捷方法，优先使用：
  - `getList()` - 获取列表（自动处理分页、搜索、排序）
  - `storeBy($data)` - 创建数据
  - `updateBy($id, $data)` - 更新数据
  - `deleteBy($id)` - 删除数据（软删除）
  - `firstBy($id, columns: [])` - 获取单条数据
  - `toggleBy($id)` - 状态切换（常用于启用/禁用）
  - `setBeforeGetList(callable)` - 列表查询前置钩子（用于关联查询等）

### 2.4 枚举 (Enum) 定义
- **必须**实现 `Catch\Enums\Enum` 接口。
- 使用 PHP 8.1+ 的 enum 语法：
  ```php
  enum UserStatus: int implements Enum
  {
      case ACTIVE = 1;    // ✅ 从1开始
      case DISABLED = 2;
      
      public function value(): int { /* ... */ }
      public function name(): string { /* ... */ }
      public function assert(int $value): bool { /* ... */ }
  }
  ```
- **整型枚举值务必从 `1` 开始递增**，绝对不要使用 `0`（PHP弱类型比较中，`0` 可能误判为 `false`）。

### 2.5 查询优化
- 优先使用模型查询构造器与关联关系，保持SQL可读性。
- 复杂查询需注意 `N+1` 问题，使用 `with()` 预加载关联数据。
- 在控制器中使用 `setBeforeGetList()` 处理关联查询：
  ```php
  $this->model->setBeforeGetList(function ($query) {
      return $query->with('relation');
  })->getList();
  ```

## 三、API与控制器规范

### 3.1 控制器基类
- **必须继承** `Catch\Base\CatchController`，不要继承 `Controller` 或其他基类。
- 控制器构造函数注入模型（推荐使用 `protected readonly`）：
  ```php
  public function __construct(
      protected readonly AppStores $model,
  ) {}
  ```

### 3.2 标准CRUD实现
- 遵循RESTful规范，标准方法实现：
  ```php
  public function index(): mixed
  {
      return $this->model->getList();
  }
  
  public function store(Request $request): mixed
  {
      return $this->model->storeBy($request->all());
  }
  
  public function show(mixed $id): mixed
  {
      return $this->model->firstBy($id, columns: $this->model->getForm());
  }
  
  public function update(mixed $id, Request $request): mixed
  {
      return $this->model->updateBy($id, $request->all());
  }
  
  public function destroy(mixed $id): mixed
  {
      return $this->model->deleteBy($id);
  }
  ```

### 3.3 响应结构统一
- **成功响应**：框架会自动处理，通常返回 `{ "code": 200, "message": "操作成功", "data": {...} }`
- **失败响应**：使用标准HTTP状态码。如 `401`（未认证）、`403`（无权限）、`422`（参数验证失败）。
- **禁止**在业务错误中使用 `200` 状态码。
- **数据字段禁止 `null`**：必须按类型返回安全空值：
  - `int/float` => `0`
  - `string` => `""`
  - `array` => `[]`
  - `object` => `{}`
  - `boolean` => `false`

### 3.4 控制器职责
- 控制器**只负责**接收请求、调用模型/服务、返回响应。
- 复杂业务逻辑应放入 `Service` 层，控制器保持精简。
- 对于简单CRUD，直接使用模型的便捷方法即可。

## 四、路由与请求规范

### 4.1 路由定义
- 模块路由定义在 `modules/ModuleName/routes/route.php` 文件中。
- 使用 `Route::adminResource()` 或 `Route::apiResource()` 定义资源路由：
  ```php
  Route::prefix('stores')->group(function(){
      Route::adminResource('app/stores', AppStoresController::class);
  });
  ```
- **多模块路由命名冲突**：使用路由前缀 `Route::prefix()` 避免冲突。
- 前端路由文件可命名为 `route.js` 放在对应视图目录，由框架自动加载。

### 4.2 请求验证
- **必须**使用 FormRequest 类进行参数验证，放在 `Http/Requests/` 目录。
- 验证类命名：`{Model}Request.php`，如 `AppStoresRequest.php`。
- 验证规则应清晰，错误信息友好。
- 在验证规则中处理软删除：
  ```php
  'name' => ['required', Rule::unique('table')->where('deleted_at', 0)->ignore($id)]
  ```

## 五、代码风格与框架特性

### 5.1 遵循框架约定
- **优先使用框架提供的基类**：
  - `Catch\Base\CatchController` - 控制器基类
  - `Catch\Base\CatchModel` - 模型基类
  - `Catch\Base\CatchRequest` - 请求验证基类（如需要）
- **使用内置工具**：
  - 敏感词过滤：`catcher\library\Trie`
  - 操作日志：`catcher\library\OperateLog`
  - 响应构建：`Catch\Support\ResponseBuilder`

### 5.2 PHP代码风格
- 遵循 PSR-12 编码规范。
- 严格类型声明：方法参数、返回值、类属性**尽可能**添加类型声明。
- 使用 `declare(strict_types=1);` 开启严格模式。
- 命名清晰：`Service`、`Repository`、`Action` 等后缀明确其职责。

### 5.3 前端代码规范
- 使用 Vue 3 Composition API。
- 组件、工具函数按模块组织。
- 构建时若遇大量TS错误想跳过，可临时修改 `package.json` 中 `build` 命令为 `vue-tsc --noEmit && vite build`。
- 前端打包输出目录：`public/admin/`（在 `vite.config.ts` 中配置 `outDir`）。

## 六、数据库迁移规范

### 6.1 迁移文件命名
- 遵循 Laravel 规范：`YYYY_MM_DD_HHMMSS_create_table_name.php`
- 放在 `modules/ModuleName/database/migrations/` 目录。

### 6.2 字段规范
- 软删除字段：`$table->unsignedInteger('deleted_at')->default(0);`（0表示未删除）
- 时间戳：使用 `$table->unsignedInteger('created_at')` 和 `$table->unsignedInteger('updated_at')`（整数时间戳，非datetime）
- 状态字段：使用 `unsignedTinyInteger`，值从1开始

### 6.3 索引与约束
- 为常用查询字段添加索引。
- 唯一约束需考虑软删除：`$table->unique(['field'], 'idx_field')->where('deleted_at', 0);`

## 七、常见"坑点"与解决方案

1. **"模块安装了，但路由/菜单不显示？"**
   - 检查 `storage/app/modules.json` 中模块是否启用
   - 检查 `ServiceProvider` 是否正确注册
   - 清除路由缓存：`php artisan route:clear`
   - 重启队列或重载模块

2. **"数据库迁移报错：Specified key was too long..."**
   - 在 `AppServiceProvider` 的 `boot` 方法中添加：
     ```php
     Schema::defaultStringLength(191);
     ```

3. **"枚举下拉框获取不到选项？"**
   - 确认枚举类实现了 `Catch\Enums\Enum` 接口
   - 确认枚举值从1开始，不使用0
   - 检查前端 `dict` 组件调用方式
   - 确认枚举类在 `Modules\Common\Enums` 命名空间下

4. **"接口返回了已删除的数据？"**
   - 模型查询**漏写了 `->where('deleted_at', 0)`**
   - 检查关联查询是否也需要添加此条件

5. **"权限配置了但没生效？"**
   - 检查角色权限分配
   - 确认是否清除了权限缓存
   - 检查权限中间件是否正确应用

6. **"前端打包后资源路径错误？"**
   - 检查 `vite.config.ts` 中的 `base` 配置
   - 确认 `outDir` 配置正确（通常为 `../public/admin`）
   - 检查 `.env` 中的 `BASE_URL` 配置

7. **"模型便捷方法不工作？"**
   - 确认模型继承自 `Catch\Base\CatchModel`
   - 检查 `$fields`、`$form`、`$searchable` 等属性是否正确配置

8. **"路由404但控制器存在？"**
   - 检查路由文件是否在 `routes/route.php`
   - 确认模块已安装并启用
   - 检查路由前缀是否正确

## 八、设计原则总结

- **单一职责**：一个类、一个方法只做一件事。
- **依赖注入**：通过容器解耦，方便测试和替换。
- **约定优于配置**：严格遵守 CatchAdmin 已有的目录和命名约定，能省去大量配置。
- **面向接口编程**：关键服务定义接口，提高扩展性。
- **充分利用框架能力**：优先使用框架提供的便捷方法，减少重复代码。

## 九、补充建议（可考虑加入）

### 9.1 服务层设计
- 对于复杂业务逻辑，建议引入 Service 层：
  - Service 类放在 `Services/` 目录
  - 职责单一，易于测试和复用
  - 通过依赖注入使用

### 9.2 事件与监听器
- 使用 Laravel 事件系统处理业务解耦：
  - 事件放在 `Events/` 目录
  - 监听器放在 `Listeners/` 目录
  - 在 `ServiceProvider` 中注册

### 9.3 队列任务
- 耗时操作应使用队列：
  - Job 类放在 `Jobs/` 目录
  - 配置队列驱动（Redis/数据库等）

### 9.4 缓存策略
- 合理使用缓存提升性能：
  - 使用 `Cache` Facade
  - 设置合理的缓存过期时间
  - 注意缓存失效策略

### 9.5 异常处理
- 自定义异常类：
  - 放在 `Exceptions/` 目录
  - 继承框架异常基类
  - 提供友好的错误信息

### 9.6 数据导出/导入
- 使用框架提供的导出功能：
  - Excel 导出类放在 `Excel/Export/` 目录
  - Excel 导入类放在 `Excel/Import/` 目录

### 9.7 API文档
- 使用注释生成API文档：
  - 控制器方法添加详细注释
  - 使用标准注释格式

### 9.8 单元测试
- 编写单元测试：
  - 测试文件放在 `tests/` 目录
  - 使用 PHPUnit 框架
  - 覆盖核心业务逻辑

### 9.9 前端组件规范
- 使用框架提供的组件：
  - `catch-table` - 表格组件
  - `catch-form` - 表单组件
  - 遵循组件使用规范

### 9.10 环境配置
- 区分开发/生产环境：
  - 使用 `.env` 文件管理配置
  - 敏感信息不要提交到版本控制
  - 使用配置缓存提升性能：`php artisan config:cache`
