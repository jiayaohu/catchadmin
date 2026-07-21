# 微信小程序（批发订货）

目录：`miniprogram/`

## 如何打开

1. 安装并打开微信开发者工具
2. 导入项目，目录选择本仓库下的 `miniprogram`
3. AppID 可先用测试号 / 游客模式
4. 详情 → 本地设置 → 勾选 **不校验合法域名**

## 接口说明（走 app 层）

默认：`http://127.0.0.1:8080/api/mp`

后端代码位置：

| 路径 | 说明 |
|------|------|
| `app/Http/Controllers/Mp/` | 小程序控制器 |
| `app/Services/Mp/` | 登录 / 目录业务 |
| `app/Http/Middleware/MpAuthMiddleware.php` | 小程序登录态 |
| `routes/mp.php` | 路由定义 |
| `config/mp.php` | 小程序配置 |

| 能力 | 方法 | 路径 |
|------|------|------|
| 公司配置 | GET | `/api/mp/company` |
| 分类 | GET | `/api/mp/categories` |
| 商品列表 | GET | `/api/mp/products` |
| 商品详情 | GET | `/api/mp/products/{id}` |
| 微信登录 | POST | `/api/mp/wxlogin`（或 `/api/mp/login`） |
| 当前用户 | GET | `/api/mp/profile` |
| 退出 | POST | `/api/mp/logout` |

### 登录参数（对齐家和集）

小程序端：

1. `button open-type="getPhoneNumber"` → `e.detail.code` 作为 `js_code`
2. `wx.login()` → `loginRes.code` 作为 `code`
3. `POST /api/mp/wxlogin` body：`{ code, js_code }`

服务端：

1. `js_code` → 微信 `getuserphonenumber` 取手机号
2. `code` → `jscode2session` 取 openid
3. 按 openid（或手机号）创建/更新 `ws_mp_users`，返回 token

`.env`：

```
WECHAT_MINI_APP_ID=xxx
WECHAT_MINI_APP_SECRET=xxx
```

本地未配置时走开发联调（派生 openid / 假手机号）。

## 购物车

暂存在本地 `Storage`（`mp_cart`），结算下单后续对接。
